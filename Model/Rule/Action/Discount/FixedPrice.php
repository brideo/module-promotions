<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Rule\Action\Discount;

use Magento\SalesRule\Model\Rule\Action\Discount\ToFixed;

/**
 * upturn_gift_fixed_price: the gift line is sold at the rule's discount amount per unit.
 *
 * Unlike the native to_fixed action, the discount never goes below zero, so a fixed price above the product's
 * price leaves the line at its normal price. Only gift lines of the rule reach this calculator.
 */
class FixedPrice extends ToFixed
{
    /**
     * @inheritdoc
     */
    public function calculate($rule, $item, $qty)
    {
        $discountData = parent::calculate($rule, $item, $qty);
        $discountData->setAmount(max(0.0, (float) $discountData->getAmount()));
        $discountData->setBaseAmount(max(0.0, (float) $discountData->getBaseAmount()));
        $discountData->setOriginalAmount(max(0.0, (float) $discountData->getOriginalAmount()));
        $discountData->setBaseOriginalAmount(max(0.0, (float) $discountData->getBaseOriginalAmount()));

        return $discountData;
    }
}
