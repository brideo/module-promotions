<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api;

/**
 * Gift promotions on a guest cart, by masked cart ID.
 *
 * @api
 */
interface GuestPromotionManagementInterface
{
    /**
     * Promotions the cart qualifies for, with their gift options.
     *
     * @param string $cartId Masked cart ID.
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getList(string $cartId): array;

    /**
     * Choose the gifts of a promotion, replacing any earlier choice.
     *
     * @param string $cartId Masked cart ID.
     * @param int $ruleId
     * @param string[] $skus
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     */
    public function selectGifts(string $cartId, int $ruleId, array $skus): array;

    /**
     * Remove a promotion's gifts and stop them being added again.
     *
     * @param string $cartId Masked cart ID.
     * @param int $ruleId
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function decline(string $cartId, int $ruleId): array;
}
