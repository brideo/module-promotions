<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Quote;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Reads the flag that marks a cart line as a gift added by a promotion rule.
 *
 * The flag is the quote item option "upturn_promo" holding the rule ID. Because it is a product custom option,
 * a gift line never merges with a paid line of the same product.
 */
class GiftLine
{
    public const OPTION_CODE = 'upturn_promo';

    /**
     * Rule that added the line, or null for a normal line.
     *
     * @param AbstractItem $item
     * @return int|null
     */
    public function getRuleId(AbstractItem $item): ?int
    {
        $option = $item->getOptionByCode(self::OPTION_CODE);
        if ($option === null) {
            return null;
        }
        $ruleId = (int) $option->getValue();

        return $ruleId > 0 ? $ruleId : null;
    }

    /**
     * Whether the line is a promotion gift.
     *
     * @param AbstractItem $item
     * @return bool
     */
    public function isGift(AbstractItem $item): bool
    {
        return $this->getRuleId($item) !== null;
    }

    /**
     * Gift lines in the cart, grouped by rule ID and keyed by SKU.
     *
     * @param Quote $quote
     * @return array<int, array<string, Quote\Item>>
     */
    public function getGiftLines(Quote $quote): array
    {
        $lines = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->isDeleted()) {
                continue;
            }
            $ruleId = $this->getRuleId($item);
            if ($ruleId !== null) {
                $lines[$ruleId][(string) $item->getSku()] = $item;
            }
        }

        return $lines;
    }
}
