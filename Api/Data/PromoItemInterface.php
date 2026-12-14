<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Marks a cart line as a promotion gift.
 *
 * @api
 */
interface PromoItemInterface extends ExtensibleDataInterface
{
    public const RULE_ID = 'rule_id';
    public const LABEL = 'label';
    public const ORIGINAL_PRICE = 'original_price';

    /**
     * Cart price rule ID that added the line.
     *
     * @return int
     */
    public function getRuleId(): int;

    /**
     * Set cart price rule ID that added the line.
     *
     * @param int $ruleId
     * @return $this
     */
    public function setRuleId(int $ruleId): static;

    /**
     * Promotion label.
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Set promotion label.
     *
     * @param string $label
     * @return $this
     */
    public function setLabel(string $label): static;

    /**
     * Unit price before the promotion.
     *
     * @return float
     */
    public function getOriginalPrice(): float;

    /**
     * Set unit price before the promotion.
     *
     * @param float $originalPrice
     * @return $this
     */
    public function setOriginalPrice(float $originalPrice): static;

    /**
     * Extension attributes.
     *
     * @return \UpturnStudio\Promotions\Api\Data\PromoItemExtensionInterface|null
     */
    public function getExtensionAttributes(): ?PromoItemExtensionInterface;

    /**
     * Set extension attributes.
     *
     * @param \UpturnStudio\Promotions\Api\Data\PromoItemExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(PromoItemExtensionInterface $extensionAttributes): static;
}
