<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\Quote;

use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Quote\Model\Quote\Item\ToOrderItem;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order\Item as OrderItem;
use UpturnStudio\Promotions\Model\Quote\GiftLine;

/**
 * Keeps the gift flag on the order item, as product_options['upturn_promotion'] = ['rule_id' => …].
 */
class CopyPromoToOrderItemPlugin
{
    public const ORDER_ITEM_OPTION = 'upturn_promotion';

    /**
     * @param GiftLine $giftLine
     */
    public function __construct(
        private readonly GiftLine $giftLine
    ) {
    }

    /**
     * Copy the rule ID to the order item's product options.
     *
     * @param ToOrderItem $subject
     * @param OrderItemInterface $orderItem
     * @param AbstractItem $item
     * @return OrderItemInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterConvert(
        ToOrderItem $subject,
        OrderItemInterface $orderItem,
        AbstractItem $item
    ): OrderItemInterface {
        $ruleId = $this->giftLine->getRuleId($item);
        if ($ruleId === null || !$orderItem instanceof OrderItem) {
            return $orderItem;
        }
        $options = $orderItem->getProductOptions() ?: [];
        $options[self::ORDER_ITEM_OPTION] = ['rule_id' => $ruleId];
        $orderItem->setProductOptions($options);

        return $orderItem;
    }
}
