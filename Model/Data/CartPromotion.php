<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use UpturnStudio\Promotions\Api\Data\CartPromotionExtensionInterface;
use UpturnStudio\Promotions\Api\Data\CartPromotionInterface;

/**
 * A promotion the cart qualifies for, with the gifts it offers.
 */
class CartPromotion extends AbstractExtensibleObject implements CartPromotionInterface
{
    /**
     * @inheritdoc
     */
    public function getRuleId(): int
    {
        return (int) $this->_get(self::RULE_ID);
    }

    /**
     * @inheritdoc
     */
    public function setRuleId(int $ruleId): static
    {
        return $this->setData(self::RULE_ID, $ruleId);
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return (string) $this->_get(self::LABEL);
    }

    /**
     * @inheritdoc
     */
    public function setLabel(string $label): static
    {
        return $this->setData(self::LABEL, $label);
    }

    /**
     * @inheritdoc
     */
    public function getStatus(): string
    {
        return (string) $this->_get(self::STATUS);
    }

    /**
     * @inheritdoc
     */
    public function setStatus(string $status): static
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @inheritdoc
     */
    public function getAction(): string
    {
        return (string) $this->_get(self::ACTION);
    }

    /**
     * @inheritdoc
     */
    public function setAction(string $action): static
    {
        return $this->setData(self::ACTION, $action);
    }

    /**
     * @inheritdoc
     */
    public function getValue(): float
    {
        return (float) $this->_get(self::VALUE);
    }

    /**
     * @inheritdoc
     */
    public function setValue(float $value): static
    {
        return $this->setData(self::VALUE, $value);
    }

    /**
     * @inheritdoc
     */
    public function getSelectionMode(): string
    {
        return (string) $this->_get(self::SELECTION_MODE);
    }

    /**
     * @inheritdoc
     */
    public function setSelectionMode(string $selectionMode): static
    {
        return $this->setData(self::SELECTION_MODE, $selectionMode);
    }

    /**
     * @inheritdoc
     */
    public function getMaxChoices(): ?int
    {
        $value = $this->_get(self::MAX_CHOICES);

        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setMaxChoices(?int $maxChoices): static
    {
        return $this->setData(self::MAX_CHOICES, $maxChoices);
    }

    /**
     * @inheritdoc
     */
    public function getOptions(): array
    {
        return (array) ($this->_get(self::OPTIONS) ?? []);
    }

    /**
     * @inheritdoc
     */
    public function setOptions(array $options): static
    {
        return $this->setData(self::OPTIONS, $options);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?CartPromotionExtensionInterface
    {
        /** @var CartPromotionExtensionInterface|null $extensionAttributes */
        $extensionAttributes = $this->_getExtensionAttributes();

        return $extensionAttributes;
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(CartPromotionExtensionInterface $extensionAttributes): static
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
