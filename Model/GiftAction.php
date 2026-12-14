<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

/**
 * The cart price rule "Apply" values this module adds, and how each prices a gift.
 *
 * The rule's discount_amount holds the value: the percent for PERCENT, the unit price for FIXED_PRICE.
 */
class GiftAction
{
    public const FREE = 'upturn_gift_free';
    public const PERCENT = 'upturn_gift_percent';
    public const FIXED_PRICE = 'upturn_gift_fixed_price';

    public const ALL = [self::FREE, self::PERCENT, self::FIXED_PRICE];

    /**
     * Whether a rule's simple_action is one of the gift actions.
     *
     * @param string|null $simpleAction
     * @return bool
     */
    public function isGiftAction(?string $simpleAction): bool
    {
        return in_array($simpleAction, self::ALL, true);
    }

    /**
     * The short code the API uses: free, percent or fixed_price.
     *
     * @param string $simpleAction
     * @return string
     */
    public function toApiCode(string $simpleAction): string
    {
        return match ($simpleAction) {
            self::PERCENT => 'percent',
            self::FIXED_PRICE => 'fixed_price',
            default => 'free',
        };
    }

    /**
     * Unit price of a gift after the promotion.
     *
     * @param string $simpleAction
     * @param float $value The rule's discount_amount.
     * @param float $price Unit price before the promotion.
     * @return float
     */
    public function promoPrice(string $simpleAction, float $value, float $price): float
    {
        return match ($simpleAction) {
            self::PERCENT => round($price * (1 - min(100.0, max(0.0, $value)) / 100), 2),
            self::FIXED_PRICE => round(min($price, max(0.0, $value)), 2),
            default => 0.0,
        };
    }
}
