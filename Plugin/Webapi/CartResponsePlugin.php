<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\Webapi;

use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\Data\CartExtensionFactory;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartItemExtensionFactory;
use Magento\Quote\Api\GuestCartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use UpturnStudio\Promotions\Model\CartPromotionProvider;

/**
 * REST: adds extension_attributes.upturn_promotions to GET /V1/carts/mine and GET /V1/guest-carts/:cartId, and
 * extension_attributes.upturn_promotion to the cart's gift lines.
 */
class CartResponsePlugin
{
    /**
     * @param CartPromotionProvider $cartPromotionProvider
     * @param CartExtensionFactory $cartExtensionFactory
     * @param CartItemExtensionFactory $cartItemExtensionFactory
     */
    public function __construct(
        private readonly CartPromotionProvider $cartPromotionProvider,
        private readonly CartExtensionFactory $cartExtensionFactory,
        private readonly CartItemExtensionFactory $cartItemExtensionFactory
    ) {
    }

    /**
     * GET /V1/carts/mine.
     *
     * @param CartManagementInterface $subject
     * @param CartInterface $result
     * @return CartInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetCartForCustomer(CartManagementInterface $subject, CartInterface $result): CartInterface
    {
        return $this->addToCart($result);
    }

    /**
     * GET /V1/guest-carts/:cartId.
     *
     * @param GuestCartRepositoryInterface $subject
     * @param CartInterface $result
     * @return CartInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(GuestCartRepositoryInterface $subject, CartInterface $result): CartInterface
    {
        return $this->addToCart($result);
    }

    /**
     * Add the cart's promotions and the gift line flags.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    private function addToCart(CartInterface $cart): CartInterface
    {
        if (!$cart instanceof Quote) {
            return $cart;
        }
        $extension = $cart->getExtensionAttributes() ?? $this->cartExtensionFactory->create();
        $extension->setUpturnPromotions($this->cartPromotionProvider->getForQuote($cart));
        $cart->setExtensionAttributes($extension);
        foreach ($cart->getItems() ?? [] as $item) {
            $promoItem = $item instanceof Item ? $this->cartPromotionProvider->getPromoItem($item) : null;
            if ($promoItem === null) {
                continue;
            }
            $itemExtension = $item->getExtensionAttributes() ?? $this->cartItemExtensionFactory->create();
            $itemExtension->setUpturnPromotion($promoItem);
            $item->setExtensionAttributes($itemExtension);
        }

        return $cart;
    }
}
