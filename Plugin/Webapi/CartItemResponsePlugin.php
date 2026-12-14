<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\Webapi;

use Magento\Quote\Api\CartItemRepositoryInterface;
use Magento\Quote\Api\Data\CartItemExtensionFactory;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use UpturnStudio\Promotions\Model\CartPromotionProvider;

/**
 * REST: adds promotion data to cart item responses.
 *
 * - Every gift line gets extension_attributes.upturn_promotion.
 * - The response to adding or updating an item (POST/PUT …/items) also gets
 *   extension_attributes.upturn_available_promotions, so a headless frontend learns about new gift offers
 *   without another request.
 */
class CartItemResponsePlugin
{
    /**
     * @param CartPromotionProvider $cartPromotionProvider
     * @param CartItemExtensionFactory $extensionFactory
     */
    public function __construct(
        private readonly CartPromotionProvider $cartPromotionProvider,
        private readonly CartItemExtensionFactory $extensionFactory
    ) {
    }

    /**
     * Add the gift flag and the cart's promotions to the saved item.
     *
     * @param CartItemRepositoryInterface $subject
     * @param CartItemInterface $result
     * @return CartItemInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterSave(CartItemRepositoryInterface $subject, CartItemInterface $result): CartItemInterface
    {
        $this->addPromoItem($result);
        $quote = $result instanceof Item ? $result->getQuote() : null;
        if ($quote instanceof Quote) {
            $extension = $result->getExtensionAttributes() ?? $this->extensionFactory->create();
            $extension->setUpturnAvailablePromotions($this->cartPromotionProvider->getForQuote($quote));
            $result->setExtensionAttributes($extension);
        }

        return $result;
    }

    /**
     * Add the gift flag to listed items.
     *
     * @param CartItemRepositoryInterface $subject
     * @param CartItemInterface[] $result
     * @return CartItemInterface[]
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(CartItemRepositoryInterface $subject, array $result): array
    {
        foreach ($result as $item) {
            $this->addPromoItem($item);
        }

        return $result;
    }

    /**
     * Set extension_attributes.upturn_promotion on a gift line.
     *
     * @param CartItemInterface $item
     * @return void
     */
    private function addPromoItem(CartItemInterface $item): void
    {
        if (!$item instanceof Item) {
            return;
        }
        $promoItem = $this->cartPromotionProvider->getPromoItem($item);
        if ($promoItem === null) {
            return;
        }
        $extension = $item->getExtensionAttributes() ?? $this->extensionFactory->create();
        $extension->setUpturnPromotion($promoItem);
        $item->setExtensionAttributes($extension);
    }
}
