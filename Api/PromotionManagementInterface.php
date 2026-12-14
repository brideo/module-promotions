<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api;

/**
 * Gift promotions on a cart, by cart ID. REST binds /V1/carts/mine/promotions with the customer's cart ID forced.
 *
 * @api
 */
interface PromotionManagementInterface
{
    /**
     * Promotions the cart qualifies for, with their gift options.
     *
     * @param int $cartId
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getList(int $cartId): array;

    /**
     * Choose the gifts of a promotion, replacing any earlier choice.
     *
     * @param int $cartId
     * @param int $ruleId
     * @param string[] $skus
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     */
    public function selectGifts(int $cartId, int $ruleId, array $skus): array;

    /**
     * Remove a promotion's gifts and stop them being added again.
     *
     * @param int $cartId
     * @param int $ruleId
     * @return \UpturnStudio\Promotions\Api\Data\CartPromotionInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function decline(int $cartId, int $ruleId): array;
}
