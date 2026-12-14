<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * A promotion the cart qualifies for, with the gifts it offers.
 *
 * @api
 */
interface CartPromotionInterface extends ExtensibleDataInterface
{
    public const RULE_ID = 'rule_id';
    public const LABEL = 'label';
    public const STATUS = 'status';
    public const ACTION = 'action';
    public const VALUE = 'value';
    public const SELECTION_MODE = 'selection_mode';
    public const MAX_CHOICES = 'max_choices';
    public const OPTIONS = 'options';

    /**
     * Cart price rule ID.
     *
     * @return int
     */
    public function getRuleId(): int;

    /**
     * Set cart price rule ID.
     *
     * @param int $ruleId
     * @return $this
     */
    public function setRuleId(int $ruleId): static;

    /**
     * Label shown to the shopper (store label, falling back to the rule name).
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Set label shown to the shopper (store label, falling back to the rule name).
     *
     * @param string $label
     * @return $this
     */
    public function setLabel(string $label): static;

    /**
     * Status: applied, awaiting_choice or declined.
     *
     * @return string
     */
    public function getStatus(): string;

    /**
     * Set the status: applied, awaiting_choice or declined.
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): static;

    /**
     * Pricing action: free, percent or fixed_price.
     *
     * @return string
     */
    public function getAction(): string;

    /**
     * Set the pricing action: free, percent or fixed_price.
     *
     * @param string $action
     * @return $this
     */
    public function setAction(string $action): static;

    /**
     * Percent off (percent) or unit price (fixed_price); 0 for free.
     *
     * @return float
     */
    public function getValue(): float;

    /**
     * Set percent off (percent) or unit price (fixed_price); 0 for free.
     *
     * @param float $value
     * @return $this
     */
    public function setValue(float $value): static;

    /**
     * Selection mode: all (every gift is added), single (choose one) or multiple (up to max_choices).
     *
     * @return string
     */
    public function getSelectionMode(): string;

    /**
     * Set the selection mode: all, single or multiple.
     *
     * @param string $selectionMode
     * @return $this
     */
    public function setSelectionMode(string $selectionMode): static;

    /**
     * Most gifts the shopper can choose in multiple mode.
     *
     * @return int|null
     */
    public function getMaxChoices(): ?int;

    /**
     * Set most gifts the shopper can choose in multiple mode.
     *
     * @param int|null $maxChoices
     * @return $this
     */
    public function setMaxChoices(?int $maxChoices): static;

    /**
     * Gift products on offer.
     *
     * @return \UpturnStudio\Promotions\Api\Data\GiftOptionInterface[]
     */
    public function getOptions(): array;

    /**
     * Set gift products on offer.
     *
     * @param \UpturnStudio\Promotions\Api\Data\GiftOptionInterface[] $options
     * @return $this
     */
    public function setOptions(array $options): static;

    /**
     * Extension attributes.
     *
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CartPromotionExtensionInterface;

    /**
     * Set extension attributes.
     *
     * @param \UpturnStudio\Promotions\Api\Data\CartPromotionExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(CartPromotionExtensionInterface $extensionAttributes): static;
}
