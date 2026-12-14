<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Psr\Log\LoggerInterface;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterface;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Model\ResourceModel\QuoteDecline;

/**
 * Keeps a cart's gift lines in step with the gift rules it qualifies for.
 *
 * - Removes gift lines whose rule no longer qualifies, or whose product is no longer a gift of the rule.
 * - "all" rules: adds every salable gift unless the shopper declined the rule.
 * - "single" / "multiple" rules: adds nothing; the shopper chooses with selectGifts().
 * - Resets gift line quantities to the configured quantity.
 *
 * Callers re-collect totals and save the cart when sync() reports a change.
 */
class GiftLineSynchronizer
{
    /** Address data key holding its cached item list (Magento\Quote\Model\Quote\Address::CACHED_ITEMS_ALL). */
    private const ADDRESS_ITEMS_CACHE = 'cached_items_all';

    /**
     * @var bool True while this service changes gift lines.
     */
    private bool $running = false;

    /**
     * @param EligibilityResolver $eligibilityResolver
     * @param RuleGiftConfigRepository $ruleGiftConfigRepository
     * @param GiftLine $giftLine
     * @param QuoteDecline $quoteDecline
     * @param ProductRepositoryInterface $productRepository
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly EligibilityResolver $eligibilityResolver,
        private readonly RuleGiftConfigRepository $ruleGiftConfigRepository,
        private readonly GiftLine $giftLine,
        private readonly QuoteDecline $quoteDecline,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Whether a sync is in progress, so cart saves it triggers do not start another.
     *
     * @return bool
     */
    public function isRunning(): bool
    {
        return $this->running;
    }

    /**
     * Bring the cart's gift lines in line with its eligible rules.
     *
     * @param Quote $quote
     * @return bool Whether any line was added, removed or changed.
     */
    public function sync(Quote $quote): bool
    {
        if ($this->running || !$quote->getIsActive()) {
            return false;
        }
        $this->running = true;
        try {
            $changed = $this->doSync($quote);
        } finally {
            $this->running = false;
        }
        if ($changed) {
            $this->resetAddressItems($quote);
        }

        return $changed;
    }

    /**
     * Replace the shopper's gift choice for a rule.
     *
     * @param Quote $quote
     * @param int $ruleId
     * @param string[] $skus
     * @return void
     * @throws InputException
     * @throws NoSuchEntityException
     */
    public function selectGifts(Quote $quote, int $ruleId, array $skus): void
    {
        $eligible = $this->eligibilityResolver->resolve($quote);
        $config = isset($eligible[$ruleId]) ? $this->ruleGiftConfigRepository->getByRuleId($ruleId) : null;
        if ($config === null) {
            throw new NoSuchEntityException(__('The cart does not qualify for promotion %1.', $ruleId));
        }
        $skus = array_values(array_unique(array_map('strval', $skus)));
        $this->validateChoice($config, $skus);

        $this->running = true;
        try {
            $lines = $this->giftLine->getGiftLines($quote)[$ruleId] ?? [];
            foreach ($lines as $sku => $line) {
                if (!in_array($sku, $skus, true)) {
                    $quote->deleteItem($line);
                }
            }
            $qtyBySku = $this->getQtyBySku($config);
            foreach ($skus as $sku) {
                if (!isset($lines[$sku]) && !$this->addGift($quote, $ruleId, $sku, $qtyBySku[$sku])) {
                    throw new InputException(__('Gift "%1" is not available.', $sku));
                }
            }
        } finally {
            $this->running = false;
        }
        $this->resetAddressItems($quote);
        if ($quote->getId()) {
            $this->quoteDecline->remove((int) $quote->getId(), $ruleId);
        }
    }

    /**
     * Remove a rule's gifts and remember that the shopper does not want them.
     *
     * @param Quote $quote
     * @param int $ruleId
     * @return void
     * @throws NoSuchEntityException When the cart does not qualify for the rule.
     */
    public function decline(Quote $quote, int $ruleId): void
    {
        if (!isset($this->eligibilityResolver->resolve($quote)[$ruleId])) {
            throw new NoSuchEntityException(__('The cart does not qualify for promotion %1.', $ruleId));
        }
        $this->running = true;
        try {
            foreach ($this->giftLine->getGiftLines($quote)[$ruleId] ?? [] as $line) {
                $quote->deleteItem($line);
            }
        } finally {
            $this->running = false;
        }
        $this->resetAddressItems($quote);
        if ($quote->getId()) {
            $this->quoteDecline->add((int) $quote->getId(), $ruleId);
        }
    }

    /**
     * Check a choice against the rule's selection mode.
     *
     * @param RuleGiftConfigInterface $config
     * @param string[] $skus
     * @return void
     * @throws InputException
     */
    public function validateChoice(RuleGiftConfigInterface $config, array $skus): void
    {
        $allowed = array_keys($this->getQtyBySku($config));
        foreach ($skus as $sku) {
            if (!in_array($sku, $allowed, true)) {
                throw new InputException(__('"%1" is not a gift of this promotion.', $sku));
            }
        }
        $count = count($skus);
        $max = $this->getMaxLines($config);
        if ($count === 0) {
            throw new InputException(__('Choose at least one gift.'));
        }
        if ($count > $max) {
            throw new InputException(__('Choose no more than %1 gift(s).', $max));
        }
    }

    /**
     * Run the sync.
     *
     * @param Quote $quote
     * @return bool
     */
    private function doSync(Quote $quote): bool
    {
        $changed = false;
        $eligible = $this->eligibilityResolver->resolve($quote);
        $configs = $this->ruleGiftConfigRepository->getByRuleIds(array_keys($eligible));
        $lines = $this->giftLine->getGiftLines($quote);

        foreach ($lines as $ruleId => $ruleLines) {
            $config = $configs[$ruleId] ?? null;
            $qtyBySku = $config ? $this->getQtyBySku($config) : [];
            $kept = 0;
            foreach ($ruleLines as $sku => $line) {
                if (!isset($qtyBySku[$sku]) || $kept >= $this->getMaxLines($config)) {
                    $quote->deleteItem($line);
                    $changed = true;
                    continue;
                }
                $kept++;
                if ((float) $line->getQty() !== $qtyBySku[$sku]) {
                    $line->setQty($qtyBySku[$sku]);
                    $changed = true;
                }
            }
        }

        $declined = $quote->getId() ? $this->quoteDecline->getRuleIds((int) $quote->getId()) : [];
        foreach ($configs as $ruleId => $config) {
            if ($config->getSelectionMode() !== SelectionMode::ALL || in_array($ruleId, $declined, true)) {
                continue;
            }
            foreach ($this->getQtyBySku($config) as $sku => $qty) {
                if (!isset($lines[$ruleId][$sku]) && $this->addGift($quote, $ruleId, $sku, $qty)) {
                    $changed = true;
                }
            }
        }

        return $changed;
    }

    /**
     * Make the addresses re-read the cart's lines.
     *
     * An address caches its item list the first time totals are collected; gift lines added or removed after that
     * would otherwise be left out of (or kept in) the next totals collection.
     *
     * @param Quote $quote
     * @return void
     */
    private function resetAddressItems(Quote $quote): void
    {
        foreach ($quote->getAllAddresses() as $address) {
            $address->unsetData(self::ADDRESS_ITEMS_CACHE);
        }
    }

    /**
     * Add one gift line.
     *
     * @param Quote $quote
     * @param int $ruleId
     * @param string $sku
     * @param float $qty
     * @return bool Whether the line was added.
     */
    private function addGift(Quote $quote, int $ruleId, string $sku, float $qty): bool
    {
        try {
            /** @var Product $product */
            $product = $this->productRepository->get($sku, false, (int) $quote->getStoreId(), true);
            if (!$product->isSalable()) {
                return false;
            }
            $product->addCustomOption(GiftLine::OPTION_CODE, (string) $ruleId);
            $result = $quote->addProduct($product, new DataObject(['qty' => $qty]));
        } catch (NoSuchEntityException | LocalizedException $e) {
            $this->logger->warning('Promotion gift could not be added', [
                'rule_id' => $ruleId,
                'sku' => $sku,
                'exception' => $e,
            ]);
            return false;
        }
        if (!$result instanceof Item) {
            $this->logger->warning('Promotion gift could not be added', [
                'rule_id' => $ruleId,
                'sku' => $sku,
                'reason' => (string) $result,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Configured quantity of each gift, keyed by SKU.
     *
     * @param RuleGiftConfigInterface $config
     * @return array<string, float>
     */
    private function getQtyBySku(RuleGiftConfigInterface $config): array
    {
        $qtyBySku = [];
        foreach ($config->getGifts() as $gift) {
            $qtyBySku[$gift->getSku()] = $gift->getQty();
        }

        return $qtyBySku;
    }

    /**
     * Most gift lines the rule allows.
     *
     * @param RuleGiftConfigInterface|null $config
     * @return int
     */
    private function getMaxLines(?RuleGiftConfigInterface $config): int
    {
        if ($config === null) {
            return 0;
        }

        return match ($config->getSelectionMode()) {
            SelectionMode::SINGLE => 1,
            SelectionMode::MULTIPLE => max(1, (int) $config->getMaxChoices()),
            default => count($config->getGifts()),
        };
    }
}
