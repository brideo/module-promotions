<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * A gift product configured on a promotion rule.
 *
 * @api
 */
interface RuleGiftInterface extends ExtensibleDataInterface
{
    public const SKU = 'sku';
    public const QTY = 'qty';
    public const SORT_ORDER = 'sort_order';

    /**
     * Product SKU.
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Set product SKU.
     *
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): static;

    /**
     * Quantity given.
     *
     * @return float
     */
    public function getQty(): float;

    /**
     * Set quantity given.
     *
     * @param float $qty
     * @return $this
     */
    public function setQty(float $qty): static;

    /**
     * Display position.
     *
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * Set display position.
     *
     * @param int $sortOrder
     * @return $this
     */
    public function setSortOrder(int $sortOrder): static;

    /**
     * Extension attributes.
     *
     * @return \UpturnStudio\Promotions\Api\Data\RuleGiftExtensionInterface|null
     */
    public function getExtensionAttributes(): ?RuleGiftExtensionInterface;

    /**
     * Set extension attributes.
     *
     * @param \UpturnStudio\Promotions\Api\Data\RuleGiftExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(RuleGiftExtensionInterface $extensionAttributes): static;
}
