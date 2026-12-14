<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Rule\Action\Discount;

use Magento\SalesRule\Model\Rule\Action\Discount\ByPercent;

/**
 * upturn_gift_free: the gift line is discounted in full.
 *
 * Only gift lines of the rule reach this calculator (see RestrictActionsToGiftLinesPlugin).
 */
class Free extends ByPercent
{
    /**
     * @inheritdoc
     */
    public function calculate($rule, $item, $qty)
    {
        return $this->_calculate($rule, $item, $qty, 100.0);
    }
}
