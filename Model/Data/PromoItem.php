<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use UpturnStudio\Promotions\Api\Data\PromoItemExtensionInterface;
use UpturnStudio\Promotions\Api\Data\PromoItemInterface;

/**
 * Marks a cart line as a promotion gift.
 */
class PromoItem extends AbstractExtensibleObject implements PromoItemInterface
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
    public function getOriginalPrice(): float
    {
        return (float) $this->_get(self::ORIGINAL_PRICE);
    }

    /**
     * @inheritdoc
     */
    public function setOriginalPrice(float $originalPrice): static
    {
        return $this->setData(self::ORIGINAL_PRICE, $originalPrice);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?PromoItemExtensionInterface
    {
        /** @var PromoItemExtensionInterface|null $extensionAttributes */
        $extensionAttributes = $this->_getExtensionAttributes();

        return $extensionAttributes;
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(PromoItemExtensionInterface $extensionAttributes): static
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
