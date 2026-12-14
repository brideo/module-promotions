<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use UpturnStudio\Promotions\Api\Data\RuleGiftExtensionInterface;
use UpturnStudio\Promotions\Api\Data\RuleGiftInterface;

/**
 * A gift product configured on a promotion rule.
 */
class RuleGift extends AbstractExtensibleObject implements RuleGiftInterface
{
    /**
     * @inheritdoc
     */
    public function getSku(): string
    {
        return (string) $this->_get(self::SKU);
    }

    /**
     * @inheritdoc
     */
    public function setSku(string $sku): static
    {
        return $this->setData(self::SKU, $sku);
    }

    /**
     * @inheritdoc
     */
    public function getQty(): float
    {
        return (float) $this->_get(self::QTY);
    }

    /**
     * @inheritdoc
     */
    public function setQty(float $qty): static
    {
        return $this->setData(self::QTY, $qty);
    }

    /**
     * @inheritdoc
     */
    public function getSortOrder(): int
    {
        return (int) $this->_get(self::SORT_ORDER);
    }

    /**
     * @inheritdoc
     */
    public function setSortOrder(int $sortOrder): static
    {
        return $this->setData(self::SORT_ORDER, $sortOrder);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?RuleGiftExtensionInterface
    {
        /** @var RuleGiftExtensionInterface|null $extensionAttributes */
        $extensionAttributes = $this->_getExtensionAttributes();

        return $extensionAttributes;
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(RuleGiftExtensionInterface $extensionAttributes): static
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
