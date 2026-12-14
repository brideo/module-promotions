<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterface;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterfaceFactory;
use UpturnStudio\Promotions\Api\Data\RuleGiftInterface;
use UpturnStudio\Promotions\Api\Data\RuleGiftInterfaceFactory;
use UpturnStudio\Promotions\Model\ResourceModel\RuleGiftConfig as RuleGiftConfigResource;

/**
 * Loads, validates and saves the gift (Y) side of cart price rules.
 */
class RuleGiftConfigRepository
{
    private const GIFT_PRODUCT_TYPES = [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL];

    /**
     * @var array<int, RuleGiftConfigInterface|null>
     */
    private array $cache = [];

    /**
     * @param RuleGiftConfigResource $resource
     * @param RuleGiftConfigInterfaceFactory $configFactory
     * @param RuleGiftInterfaceFactory $giftFactory
     * @param ProductRepositoryInterface $productRepository
     */
    public function __construct(
        private readonly RuleGiftConfigResource $resource,
        private readonly RuleGiftConfigInterfaceFactory $configFactory,
        private readonly RuleGiftInterfaceFactory $giftFactory,
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    /**
     * Gift settings of one rule, or null when it has none.
     *
     * @param int $ruleId
     * @return RuleGiftConfigInterface|null
     */
    public function getByRuleId(int $ruleId): ?RuleGiftConfigInterface
    {
        return $this->getByRuleIds([$ruleId])[$ruleId] ?? null;
    }

    /**
     * Gift settings of several rules, keyed by rule ID. Rules without settings are left out.
     *
     * @param int[] $ruleIds
     * @return array<int, RuleGiftConfigInterface>
     */
    public function getByRuleIds(array $ruleIds): array
    {
        $missing = array_values(array_filter(
            array_map('intval', $ruleIds),
            fn (int $ruleId): bool => !array_key_exists($ruleId, $this->cache)
        ));
        if ($missing !== []) {
            $rows = $this->resource->loadByRuleIds($missing);
            foreach ($missing as $ruleId) {
                $this->cache[$ruleId] = isset($rows[$ruleId]) ? $this->fromArray($rows[$ruleId]) : null;
            }
        }
        $result = [];
        foreach ($ruleIds as $ruleId) {
            $config = $this->cache[(int) $ruleId] ?? null;
            if ($config !== null) {
                $result[(int) $ruleId] = $config;
            }
        }

        return $result;
    }

    /**
     * Validate and save a rule's gift settings.
     *
     * @param int $ruleId
     * @param RuleGiftConfigInterface $config
     * @return void
     * @throws InputException
     */
    public function save(int $ruleId, RuleGiftConfigInterface $config): void
    {
        $gifts = $this->validate($config);
        $this->resource->replace(
            $ruleId,
            $config->getSelectionMode(),
            $config->getSelectionMode() === SelectionMode::MULTIPLE ? $config->getMaxChoices() : null,
            $gifts
        );
        unset($this->cache[$ruleId]);
    }

    /**
     * Remove a rule's gift settings.
     *
     * @param int $ruleId
     * @return void
     */
    public function deleteByRuleId(int $ruleId): void
    {
        $this->resource->deleteByRuleId($ruleId);
        unset($this->cache[$ruleId]);
    }

    /**
     * Build a config object from an array, as posted by the admin form or read from the database.
     *
     * @param array<string,mixed> $data
     * @return RuleGiftConfigInterface
     */
    public function fromArray(array $data): RuleGiftConfigInterface
    {
        $gifts = [];
        foreach ((array) ($data['gifts'] ?? []) as $position => $row) {
            if (!is_array($row) || trim((string) ($row['sku'] ?? '')) === '') {
                continue;
            }
            /** @var RuleGiftInterface $gift */
            $gift = $this->giftFactory->create();
            $gift->setSku(trim((string) $row['sku']))
                ->setQty((float) (($row['qty'] ?? '') === '' ? 1 : $row['qty']))
                ->setSortOrder((int) ($row['sort_order'] ?? $row['position'] ?? $position));
            $gifts[] = $gift;
        }
        $maxChoices = $data['max_choices'] ?? null;
        /** @var RuleGiftConfigInterface $config */
        $config = $this->configFactory->create();
        $config->setSelectionMode((string) ($data['selection_mode'] ?? SelectionMode::ALL))
            ->setMaxChoices($maxChoices === null || $maxChoices === '' ? null : (int) $maxChoices)
            ->setGifts($gifts);

        return $config;
    }

    /**
     * Shape a config for the admin form.
     *
     * @param RuleGiftConfigInterface $config
     * @return array{selection_mode:string,max_choices:int|null,gifts:list<array{sku:string,qty:float,sort_order:int}>}
     */
    public function toArray(RuleGiftConfigInterface $config): array
    {
        $gifts = [];
        foreach ($config->getGifts() as $gift) {
            $gifts[] = ['sku' => $gift->getSku(), 'qty' => $gift->getQty(), 'sort_order' => $gift->getSortOrder()];
        }

        return [
            'selection_mode' => $config->getSelectionMode(),
            'max_choices' => $config->getMaxChoices(),
            'gifts' => $gifts,
        ];
    }

    /**
     * Check the settings and return the gift rows to store.
     *
     * @param RuleGiftConfigInterface $config
     * @return list<array{sku:string,qty:float,sort_order:int}>
     * @throws InputException
     */
    private function validate(RuleGiftConfigInterface $config): array
    {
        $mode = $config->getSelectionMode();
        if (!in_array($mode, [SelectionMode::ALL, SelectionMode::SINGLE, SelectionMode::MULTIPLE], true)) {
            throw new InputException(__('Gift selection mode "%1" is not valid.', $mode));
        }
        $rows = [];
        foreach ($config->getGifts() as $gift) {
            $sku = trim($gift->getSku());
            if ($sku === '' || isset($rows[$sku])) {
                continue;
            }
            if ($gift->getQty() <= 0) {
                throw new InputException(__('Gift "%1" needs a quantity above 0.', $sku));
            }
            try {
                $product = $this->productRepository->get($sku);
            } catch (NoSuchEntityException $e) {
                throw new InputException(__('Gift product "%1" does not exist.', $sku));
            }
            if (!in_array($product->getTypeId(), self::GIFT_PRODUCT_TYPES, true)) {
                throw new InputException(__('Gift product "%1" must be a simple or virtual product.', $sku));
            }
            $rows[$sku] = ['sku' => $sku, 'qty' => $gift->getQty(), 'sort_order' => $gift->getSortOrder()];
        }
        if ($rows === []) {
            throw new InputException(__('Add at least one gift product.'));
        }
        if ($mode === SelectionMode::MULTIPLE
            && ($config->getMaxChoices() === null || $config->getMaxChoices() < 1)
        ) {
            throw new InputException(__('Set how many gifts the shopper can choose.'));
        }

        return array_values($rows);
    }
}
