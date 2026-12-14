<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use UpturnStudio\Promotions\Api\GuestPromotionManagementInterface;
use UpturnStudio\Promotions\Api\PromotionManagementInterface;

/**
 * @inheritdoc
 */
class GuestPromotionManagement implements GuestPromotionManagementInterface
{
    /**
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId
     * @param PromotionManagementInterface $promotionManagement
     */
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly PromotionManagementInterface $promotionManagement
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getList(string $cartId): array
    {
        return $this->promotionManagement->getList($this->maskedQuoteIdToQuoteId->execute($cartId));
    }

    /**
     * @inheritdoc
     */
    public function selectGifts(string $cartId, int $ruleId, array $skus): array
    {
        return $this->promotionManagement->selectGifts(
            $this->maskedQuoteIdToQuoteId->execute($cartId),
            $ruleId,
            $skus
        );
    }

    /**
     * @inheritdoc
     */
    public function decline(string $cartId, int $ruleId): array
    {
        return $this->promotionManagement->decline($this->maskedQuoteIdToQuoteId->execute($cartId), $ruleId);
    }
}
