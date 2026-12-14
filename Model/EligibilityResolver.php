<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\ResourceModel\Rule\CollectionFactory as RuleCollectionFactory;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Utility;
use UpturnStudio\Promotions\Model\Quote\GiftLine;

/**
 * Works out which gift rules a cart qualifies for.
 *
 * Website, customer group, dates, coupon and usage limits come from the native rule filters; the X side is the
 * rule's own conditions. Gift lines never count towards X: product conditions skip them (see
 * ExcludeGiftLinesFromConditionsPlugin) and their totals are taken off the address while the conditions run.
 */
class EligibilityResolver
{
    private const ADDRESS_TOTALS = [
        'base_subtotal' => 'base_row_total',
        'base_subtotal_total_incl_tax' => 'base_row_total_incl_tax',
        'base_subtotal_with_discount' => null,
        'subtotal' => 'row_total',
        'total_qty' => 'qty',
        'weight' => 'row_weight',
    ];

    /**
     * @param RuleCollectionFactory $ruleCollectionFactory
     * @param Utility $utility
     * @param GiftLine $giftLine
     * @param Config $config
     */
    public function __construct(
        private readonly RuleCollectionFactory $ruleCollectionFactory,
        private readonly Utility $utility,
        private readonly GiftLine $giftLine,
        private readonly Config $config
    ) {
    }

    /**
     * Gift rules the cart qualifies for, keyed by rule ID, in priority order.
     *
     * @param Quote $quote
     * @return array<int, Rule>
     */
    public function resolve(Quote $quote): array
    {
        $websiteId = (int) $quote->getStore()->getWebsiteId();
        if (!$quote->getItemsCount() || !$this->config->isEnabled($websiteId)) {
            return [];
        }
        $address = $this->getAddress($quote);
        $rules = $this->ruleCollectionFactory->create()
            ->setValidationFilter(
                $websiteId,
                (int) $quote->getCustomerGroupId(),
                (string) $quote->getCouponCode(),
                null,
                $address
            )
            ->addFieldToFilter('simple_action', ['in' => GiftAction::ALL])
            ->setOrder('sort_order', 'ASC');

        $saved = $this->excludeGiftLineTotals($quote, $address);
        $eligible = [];
        try {
            /** @var Rule $rule */
            foreach ($rules as $rule) {
                if ($this->utility->canProcessRule($rule, $address)) {
                    $eligible[(int) $rule->getId()] = $rule;
                }
            }
        } finally {
            $address->addData($saved);
        }

        return $eligible;
    }

    /**
     * The address cart rules validate against.
     *
     * @param Quote $quote
     * @return Address
     */
    private function getAddress(Quote $quote): Address
    {
        return $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
    }

    /**
     * Take gift lines off the address totals that address conditions read, and return the original values.
     *
     * @param Quote $quote
     * @param Address $address
     * @return array<string, mixed>
     */
    private function excludeGiftLineTotals(Quote $quote, Address $address): array
    {
        $saved = [];
        foreach (array_keys(self::ADDRESS_TOTALS) as $field) {
            $saved[$field] = $address->getData($field);
        }
        $deduct = array_fill_keys(array_keys(self::ADDRESS_TOTALS), 0.0);
        foreach ($quote->getAllVisibleItems() as $item) {
            if (!$this->giftLine->isGift($item)) {
                continue;
            }
            foreach (self::ADDRESS_TOTALS as $field => $itemField) {
                $deduct[$field] += $itemField === null
                    ? (float) $item->getBaseRowTotal() - (float) $item->getBaseDiscountAmount()
                    : (float) $item->getData($itemField);
            }
        }
        foreach ($deduct as $field => $amount) {
            if ($amount > 0 && $saved[$field] !== null) {
                $address->addData([$field => max(0.0, (float) $saved[$field] - $amount)]);
            }
        }

        return $saved;
    }
}
