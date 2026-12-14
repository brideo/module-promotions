<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\UrlInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use Magento\SalesRule\Model\Rule;
use UpturnStudio\Promotions\Api\Data\CartPromotionInterface;
use UpturnStudio\Promotions\Api\Data\CartPromotionInterfaceFactory;
use UpturnStudio\Promotions\Api\Data\GiftOptionInterface;
use UpturnStudio\Promotions\Api\Data\GiftOptionInterfaceFactory;
use UpturnStudio\Promotions\Api\Data\PromoItemInterface;
use UpturnStudio\Promotions\Api\Data\PromoItemInterfaceFactory;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterface;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Model\ResourceModel\QuoteDecline;

/**
 * Builds the promotion data the API returns for a cart: the promotions it qualifies for, with their gift
 * options, and the flag on each gift line. Shared by the REST and GraphQL bindings.
 */
class CartPromotionProvider
{
    public const STATUS_APPLIED = 'applied';
    public const STATUS_AWAITING_CHOICE = 'awaiting_choice';
    public const STATUS_DECLINED = 'declined';

    /**
     * @var array<string, Product|null>
     */
    private array $products = [];

    /**
     * @var array<int, string>
     */
    private array $ruleLabels = [];

    /**
     * @param EligibilityResolver $eligibilityResolver
     * @param RuleGiftConfigRepository $ruleGiftConfigRepository
     * @param GiftLine $giftLine
     * @param QuoteDecline $quoteDecline
     * @param ProductRepositoryInterface $productRepository
     * @param RuleRepositoryInterface $ruleRepository
     * @param CartPromotionInterfaceFactory $cartPromotionFactory
     * @param GiftOptionInterfaceFactory $giftOptionFactory
     * @param PromoItemInterfaceFactory $promoItemFactory
     * @param PriceCurrencyInterface $priceCurrency
     * @param GiftAction $giftAction
     */
    public function __construct(
        private readonly EligibilityResolver $eligibilityResolver,
        private readonly RuleGiftConfigRepository $ruleGiftConfigRepository,
        private readonly GiftLine $giftLine,
        private readonly QuoteDecline $quoteDecline,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly RuleRepositoryInterface $ruleRepository,
        private readonly CartPromotionInterfaceFactory $cartPromotionFactory,
        private readonly GiftOptionInterfaceFactory $giftOptionFactory,
        private readonly PromoItemInterfaceFactory $promoItemFactory,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly GiftAction $giftAction
    ) {
    }

    /**
     * Promotions the cart qualifies for, in priority order.
     *
     * @param Quote $quote
     * @return CartPromotionInterface[]
     */
    public function getForQuote(Quote $quote): array
    {
        $eligible = $this->eligibilityResolver->resolve($quote);
        if ($eligible === []) {
            return [];
        }
        $configs = $this->ruleGiftConfigRepository->getByRuleIds(array_keys($eligible));
        $lines = $this->giftLine->getGiftLines($quote);
        $declined = $quote->getId() ? $this->quoteDecline->getRuleIds((int) $quote->getId()) : [];

        $promotions = [];
        foreach ($eligible as $ruleId => $rule) {
            $config = $configs[$ruleId] ?? null;
            if ($config === null) {
                continue;
            }
            $ruleLines = $lines[$ruleId] ?? [];
            $status = match (true) {
                $ruleLines !== [] => self::STATUS_APPLIED,
                in_array($ruleId, $declined, true) => self::STATUS_DECLINED,
                $config->getSelectionMode() !== SelectionMode::ALL => self::STATUS_AWAITING_CHOICE,
                default => self::STATUS_APPLIED,
            };
            $action = (string) $rule->getSimpleAction();
            /** @var CartPromotionInterface $promotion */
            $promotion = $this->cartPromotionFactory->create();
            $promotion->setRuleId($ruleId)
                ->setLabel($this->getRuleLabel($rule, (int) $quote->getStoreId()))
                ->setStatus($status)
                ->setAction($this->giftAction->toApiCode($action))
                ->setValue($action === GiftAction::FREE ? 0.0 : (float) $rule->getDiscountAmount())
                ->setSelectionMode($config->getSelectionMode())
                ->setMaxChoices($this->getMaxChoices($config))
                ->setOptions($this->getOptions($quote, $rule, $config, $ruleLines));
            $promotions[] = $promotion;
        }

        return $promotions;
    }

    /**
     * The gift flag for a cart line, or null for a normal line.
     *
     * @param AbstractItem $item
     * @return PromoItemInterface|null
     */
    public function getPromoItem(AbstractItem $item): ?PromoItemInterface
    {
        $ruleId = $this->giftLine->getRuleId($item);
        if ($ruleId === null) {
            return null;
        }
        /** @var PromoItemInterface $promoItem */
        $promoItem = $this->promoItemFactory->create();
        $promoItem->setRuleId($ruleId)
            ->setLabel($this->getRuleLabelById($ruleId, (int) $item->getStoreId()))
            ->setOriginalPrice((float) $item->getPrice());

        return $promoItem;
    }

    /**
     * Gift options of a rule, with prices in the cart currency and whether each is in the cart.
     *
     * @param Quote $quote
     * @param Rule $rule
     * @param RuleGiftConfigInterface $config
     * @param array<string,Quote\Item> $ruleLines
     * @return GiftOptionInterface[]
     */
    private function getOptions(Quote $quote, Rule $rule, RuleGiftConfigInterface $config, array $ruleLines): array
    {
        $options = [];
        foreach ($config->getGifts() as $gift) {
            $sku = $gift->getSku();
            $product = $this->getProduct($sku, (int) $quote->getStoreId());
            if ($product === null) {
                continue;
            }
            $line = $ruleLines[$sku] ?? null;
            $basePrice = $line !== null
                ? (float) $line->getBasePrice()
                : (float) $product->getPriceInfo()->getPrice('final_price')->getAmount()->getBaseAmount();
            $basePromoPrice = $this->giftAction->promoPrice(
                (string) $rule->getSimpleAction(),
                (float) $rule->getDiscountAmount(),
                $basePrice
            );
            /** @var GiftOptionInterface $option */
            $option = $this->giftOptionFactory->create();
            $option->setSku($sku)
                ->setName((string) $product->getName())
                ->setQty($gift->getQty())
                ->setOriginalPrice((float) $this->priceCurrency->convertAndRound($basePrice, $quote->getStore()))
                ->setPromoPrice((float) $this->priceCurrency->convertAndRound($basePromoPrice, $quote->getStore()))
                ->setIsSalable((bool) $product->isSalable())
                ->setIsSelected($line !== null)
                ->setImageUrl($this->getImageUrl($product));
            $options[] = $option;
        }

        return $options;
    }

    /**
     * Most gifts the shopper can choose.
     *
     * @param RuleGiftConfigInterface $config
     * @return int|null
     */
    private function getMaxChoices(RuleGiftConfigInterface $config): ?int
    {
        return match ($config->getSelectionMode()) {
            SelectionMode::SINGLE => 1,
            SelectionMode::MULTIPLE => $config->getMaxChoices(),
            default => null,
        };
    }

    /**
     * Store label of a rule, falling back to its name.
     *
     * @param Rule $rule
     * @param int $storeId
     * @return string
     */
    private function getRuleLabel(Rule $rule, int $storeId): string
    {
        return (string) ($rule->getStoreLabel($storeId) ?: $rule->getName());
    }

    /**
     * Store label of a rule by ID.
     *
     * @param int $ruleId
     * @param int $storeId
     * @return string
     */
    private function getRuleLabelById(int $ruleId, int $storeId): string
    {
        if (isset($this->ruleLabels[$ruleId])) {
            return $this->ruleLabels[$ruleId];
        }
        try {
            $rule = $this->ruleRepository->getById($ruleId);
        } catch (NoSuchEntityException $e) {
            return $this->ruleLabels[$ruleId] = '';
        }
        $label = (string) $rule->getName();
        $fallback = null;
        foreach ($rule->getStoreLabels() ?? [] as $storeLabel) {
            if ((int) $storeLabel->getStoreId() === $storeId && $storeLabel->getStoreLabel()) {
                $fallback = null;
                $label = $storeLabel->getStoreLabel();
                break;
            }
            if ((int) $storeLabel->getStoreId() === 0 && $storeLabel->getStoreLabel()) {
                $fallback = $storeLabel->getStoreLabel();
            }
        }

        return $this->ruleLabels[$ruleId] = (string) ($fallback ?? $label);
    }

    /**
     * Load a gift product for the store.
     *
     * @param string $sku
     * @param int $storeId
     * @return Product|null
     */
    private function getProduct(string $sku, int $storeId): ?Product
    {
        $key = $storeId . '|' . $sku;
        if (!array_key_exists($key, $this->products)) {
            try {
                /** @var Product $product */
                $product = $this->productRepository->get($sku, false, $storeId);
                $this->products[$key] = $product;
            } catch (NoSuchEntityException $e) {
                $this->products[$key] = null;
            }
        }

        return $this->products[$key];
    }

    /**
     * Small image URL of a product.
     *
     * @param Product $product
     * @return string|null
     */
    private function getImageUrl(Product $product): ?string
    {
        $path = (string) ($product->getData('small_image') ?: $product->getData('image'));
        if ($path === '' || $path === 'no_selection') {
            return null;
        }

        return $product->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA)
            . 'catalog/product/' . ltrim($path, '/');
    }
}
