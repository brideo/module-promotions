<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Model;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Model\GiftAction;

#[CoversClass(GiftAction::class)]
class GiftActionTest extends TestCase
{
    /**
     * @return array<string, array{string, float, float, float}>
     */
    public static function promoPriceCases(): array
    {
        return [
            'free' => [GiftAction::FREE, 0.0, 20.0, 0.0],
            'percent' => [GiftAction::PERCENT, 25.0, 20.0, 15.0],
            'percent above 100 is capped' => [GiftAction::PERCENT, 150.0, 20.0, 0.0],
            'fixed price' => [GiftAction::FIXED_PRICE, 5.0, 20.0, 5.0],
            'fixed price above the price keeps the price' => [GiftAction::FIXED_PRICE, 30.0, 20.0, 20.0],
        ];
    }

    #[DataProvider('promoPriceCases')]
    public function testPromoPrice(string $action, float $value, float $price, float $expected): void
    {
        $this->assertSame($expected, (new GiftAction())->promoPrice($action, $value, $price));
    }

    public function testRecognisesOnlyGiftActions(): void
    {
        $giftAction = new GiftAction();
        $this->assertTrue($giftAction->isGiftAction(GiftAction::FIXED_PRICE));
        $this->assertFalse($giftAction->isGiftAction('by_percent'));
        $this->assertFalse($giftAction->isGiftAction(null));
    }

    public function testApiCodes(): void
    {
        $giftAction = new GiftAction();
        $this->assertSame('free', $giftAction->toApiCode(GiftAction::FREE));
        $this->assertSame('percent', $giftAction->toApiCode(GiftAction::PERCENT));
        $this->assertSame('fixed_price', $giftAction->toApiCode(GiftAction::FIXED_PRICE));
    }
}
