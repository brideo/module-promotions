<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Plugin\SalesRule;

use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use Magento\SalesRule\Model\Rule\Condition\Product;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Plugin\SalesRule\ExcludeGiftLinesFromConditionsPlugin;

#[CoversClass(ExcludeGiftLinesFromConditionsPlugin::class)]
class ExcludeGiftLinesFromConditionsPluginTest extends TestCase
{
    public function testGiftLinesNeverMatchProductConditions(): void
    {
        $plugin = new ExcludeGiftLinesFromConditionsPlugin(new GiftLine());
        $condition = $this->createStub(Product::class);

        $option = $this->createStub(Option::class);
        $option->method('getValue')->willReturn('5');
        $gift = $this->createStub(Item::class);
        $gift->method('getOptionByCode')->willReturn($option);
        $paid = $this->createStub(Item::class);
        $paid->method('getOptionByCode')->willReturn(null);

        $this->assertFalse($plugin->afterValidate($condition, true, $gift));
        $this->assertTrue($plugin->afterValidate($condition, true, $paid));
        $this->assertFalse($plugin->afterValidate($condition, false, $paid));
    }
}
