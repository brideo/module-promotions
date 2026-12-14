<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * A gift product on offer.
 *
 * @api
 */
interface GiftOptionInterface extends ExtensibleDataInterface
{
    public const SKU = 'sku';
    public const NAME = 'name';
    public const QTY = 'qty';
    public const ORIGINAL_PRICE = 'original_price';
    public const PROMO_PRICE = 'promo_price';
    public const IS_SALABLE = 'is_salable';
    public const IS_SELECTED = 'is_selected';
    public const IMAGE_URL = 'image_url';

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
     * Product name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Set product name.
     *
     * @param string $name
     * @return $this
     */
    public function setName(string $name): static;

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
     * Unit price after the promotion.
     *
     * @return float
     */
    public function getPromoPrice(): float;

    /**
     * Set unit price after the promotion.
     *
     * @param float $promoPrice
     * @return $this
     */
    public function setPromoPrice(float $promoPrice): static;

    /**
     * Whether the product can be added now.
     *
     * @return bool
     */
    public function getIsSalable(): bool;

    /**
     * Set whether the product can be added now.
     *
     * @param bool $isSalable
     * @return $this
     */
    public function setIsSalable(bool $isSalable): static;

    /**
     * Whether the gift is in the cart.
     *
     * @return bool
     */
    public function getIsSelected(): bool;

    /**
     * Set whether the gift is in the cart.
     *
     * @param bool $isSelected
     * @return $this
     */
    public function setIsSelected(bool $isSelected): static;

    /**
     * Small image URL.
     *
     * @return string|null
     */
    public function getImageUrl(): ?string;

    /**
     * Set small image URL.
     *
     * @param string|null $imageUrl
     * @return $this
     */
    public function setImageUrl(?string $imageUrl): static;

    /**
     * Extension attributes.
     *
     * @return \UpturnStudio\Promotions\Api\Data\GiftOptionExtensionInterface|null
     */
    public function getExtensionAttributes(): ?GiftOptionExtensionInterface;

    /**
     * Set extension attributes.
     *
     * @param \UpturnStudio\Promotions\Api\Data\GiftOptionExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(GiftOptionExtensionInterface $extensionAttributes): static;
}
