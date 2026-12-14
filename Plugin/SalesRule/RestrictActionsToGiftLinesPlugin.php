<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\SalesRule;

use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Rule\Condition\Product\Combine;
use UpturnStudio\Promotions\Model\GiftAction;
use UpturnStudio\Promotions\Model\Quote\GiftLine;

/**
 * Gift lines are discounted by their own rule and nothing else.
 *
 * - A gift rule's actions match only the gift lines it added, whatever its "Apply to" conditions say.
 * - Any other rule's actions never match a gift line, even with an empty "Apply to" (all items).
 *
 * Applies to a rule's actions root only: the same class is used for "product found" and "subselection"
 * conditions, which validate the address and are left alone.
 */
class RestrictActionsToGiftLinesPlugin
{
    /**
     * @param GiftLine $giftLine
     * @param GiftAction $giftAction
     */
    public function __construct(
        private readonly GiftLine $giftLine,
        private readonly GiftAction $giftAction
    ) {
    }

    /**
     * Decide whether the rule's actions match the cart line.
     *
     * @param Combine $subject
     * @param bool $result
     * @param AbstractModel $model
     * @return bool
     */
    public function afterValidate(Combine $subject, $result, AbstractModel $model)
    {
        if (!$model instanceof AbstractItem) {
            return $result;
        }
        $rule = $subject->getData('rule');
        if (!$rule instanceof Rule || $rule->getActions() !== $subject) {
            return $result;
        }
        $giftRuleId = $this->giftLine->getRuleId($model);
        if ($this->giftAction->isGiftAction((string) $rule->getSimpleAction())) {
            return $giftRuleId === (int) $rule->getId();
        }

        return $giftRuleId === null ? $result : false;
    }
}
