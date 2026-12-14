<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\SalesRule;

use Magento\SalesRule\Model\Rule\Action\SimpleActionOptionsProvider;
use UpturnStudio\Promotions\Model\GiftAction;

/**
 * Adds the gift actions to the cart price rule "Apply" list.
 */
class AddActionOptionsPlugin
{
    /**
     * Append the three gift actions.
     *
     * @param SimpleActionOptionsProvider $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterToOptionArray(SimpleActionOptionsProvider $subject, array $result): array
    {
        $result[] = [
            'label' => __('Gift products: free (set gifts below)'),
            'value' => GiftAction::FREE,
        ];
        $result[] = [
            'label' => __('Gift products: percent off (discount amount is the percent)'),
            'value' => GiftAction::PERCENT,
        ];
        $result[] = [
            'label' => __('Gift products: fixed price (discount amount is the unit price)'),
            'value' => GiftAction::FIXED_PRICE,
        ];

        return $result;
    }
}
