<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use UpturnStudio\Promotions\Api\PromotionManagementInterface;

/**
 * @inheritdoc
 */
class PromotionManagement implements PromotionManagementInterface
{
    /**
     * @param CartRepositoryInterface $cartRepository
     * @param GiftLineSynchronizer $synchronizer
     * @param CartPromotionProvider $cartPromotionProvider
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly GiftLineSynchronizer $synchronizer,
        private readonly CartPromotionProvider $cartPromotionProvider
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getList(int $cartId): array
    {
        return $this->cartPromotionProvider->getForQuote($this->getQuote($cartId));
    }

    /**
     * @inheritdoc
     */
    public function selectGifts(int $cartId, int $ruleId, array $skus): array
    {
        $quote = $this->getQuote($cartId);
        $this->synchronizer->selectGifts($quote, $ruleId, $skus);

        return $this->saveAndList($quote);
    }

    /**
     * @inheritdoc
     */
    public function decline(int $cartId, int $ruleId): array
    {
        $quote = $this->getQuote($cartId);
        $this->synchronizer->decline($quote, $ruleId);

        return $this->saveAndList($quote);
    }

    /**
     * Collect totals, save and list the cart's promotions.
     *
     * @param Quote $quote
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     */
    public function saveAndList(Quote $quote): array
    {
        $this->saveCart($quote);

        return $this->cartPromotionProvider->getForQuote($quote);
    }

    /**
     * Re-collect totals and save the cart after its gift lines changed.
     *
     * @param Quote $quote
     * @return void
     */
    public function saveCart(Quote $quote): void
    {
        $quote->setTotalsCollectedFlag(false);
        $this->cartRepository->save($quote);
    }

    /**
     * Active cart by ID.
     *
     * @param int $cartId
     * @return Quote
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function getQuote(int $cartId): Quote
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);

        return $quote;
    }
}
