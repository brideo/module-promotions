<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use UpturnStudio\Promotions\Api\Data\GiftOptionExtensionInterface;
use UpturnStudio\Promotions\Api\Data\GiftOptionInterface;

/**
 * A gift product on offer.
 */
class GiftOption extends AbstractExtensibleObject implements GiftOptionInterface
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
    public function getName(): string
    {
        return (string) $this->_get(self::NAME);
    }

    /**
     * @inheritdoc
     */
    public function setName(string $name): static
    {
        return $this->setData(self::NAME, $name);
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
    public function getPromoPrice(): float
    {
        return (float) $this->_get(self::PROMO_PRICE);
    }

    /**
     * @inheritdoc
     */
    public function setPromoPrice(float $promoPrice): static
    {
        return $this->setData(self::PROMO_PRICE, $promoPrice);
    }

    /**
     * @inheritdoc
     */
    public function getIsSalable(): bool
    {
        return (bool) $this->_get(self::IS_SALABLE);
    }

    /**
     * @inheritdoc
     */
    public function setIsSalable(bool $isSalable): static
    {
        return $this->setData(self::IS_SALABLE, $isSalable);
    }

    /**
     * @inheritdoc
     */
    public function getIsSelected(): bool
    {
        return (bool) $this->_get(self::IS_SELECTED);
    }

    /**
     * @inheritdoc
     */
    public function setIsSelected(bool $isSelected): static
    {
        return $this->setData(self::IS_SELECTED, $isSelected);
    }

    /**
     * @inheritdoc
     */
    public function getImageUrl(): ?string
    {
        $value = $this->_get(self::IMAGE_URL);

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setImageUrl(?string $imageUrl): static
    {
        return $this->setData(self::IMAGE_URL, $imageUrl);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?GiftOptionExtensionInterface
    {
        /** @var GiftOptionExtensionInterface|null $extensionAttributes */
        $extensionAttributes = $this->_getExtensionAttributes();

        return $extensionAttributes;
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(GiftOptionExtensionInterface $extensionAttributes): static
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
