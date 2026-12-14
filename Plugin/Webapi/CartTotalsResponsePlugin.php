<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\Webapi;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\CartTotalRepositoryInterface;
use Magento\Quote\Api\Data\TotalsExtensionFactory;
use Magento\Quote\Api\Data\TotalsInterface;
use Magento\Quote\Model\Quote;
use UpturnStudio\Promotions\Model\CartPromotionProvider;

/**
 * REST: adds extension_attributes.upturn_promotions to GET …/carts/mine/totals and …/guest-carts/:cartId/totals
 * (guest totals delegate to this repository).
 */
class CartTotalsResponsePlugin
{
    /**
     * @param CartPromotionProvider $cartPromotionProvider
     * @param CartRepositoryInterface $cartRepository
     * @param TotalsExtensionFactory $extensionFactory
     */
    public function __construct(
        private readonly CartPromotionProvider $cartPromotionProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly TotalsExtensionFactory $extensionFactory
    ) {
    }

    /**
     * Add the cart's promotions to the totals.
     *
     * @param CartTotalRepositoryInterface $subject
     * @param TotalsInterface $result
     * @param int $cartId
     * @return TotalsInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(CartTotalRepositoryInterface $subject, TotalsInterface $result, $cartId): TotalsInterface
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive((int) $cartId);
        $extension = $result->getExtensionAttributes() ?? $this->extensionFactory->create();
        $extension->setUpturnPromotions($this->cartPromotionProvider->getForQuote($quote));
        $result->setExtensionAttributes($extension);

        return $result;
    }
}
