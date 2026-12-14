<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\SalesRule;

use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\SalesRule\Model\Rule\Condition\Product;
use UpturnStudio\Promotions\Model\Quote\GiftLine;

/**
 * Gift lines never match a cart rule's product conditions.
 *
 * This keeps gifts from counting towards the X side of any rule (a free item in a category does not help reach
 * "spend £50 in the category") and stops other cart rules discounting them again.
 */
class ExcludeGiftLinesFromConditionsPlugin
{
    /**
     * @param GiftLine $giftLine
     */
    public function __construct(
        private readonly GiftLine $giftLine
    ) {
    }

    /**
     * Fail the condition for gift lines.
     *
     * @param Product $subject
     * @param bool $result
     * @param AbstractModel $model
     * @return bool
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterValidate(Product $subject, $result, AbstractModel $model)
    {
        if ($result && $model instanceof AbstractItem && $this->giftLine->isGift($model)) {
            return false;
        }

        return $result;
    }
}
