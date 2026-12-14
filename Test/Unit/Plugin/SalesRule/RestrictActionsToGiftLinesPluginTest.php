<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Plugin\SalesRule;

use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Rule\Condition\Product\Combine;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Model\GiftAction;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Plugin\SalesRule\RestrictActionsToGiftLinesPlugin;

#[CoversClass(RestrictActionsToGiftLinesPlugin::class)]
class RestrictActionsToGiftLinesPluginTest extends TestCase
{
    private RestrictActionsToGiftLinesPlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new RestrictActionsToGiftLinesPlugin(new GiftLine(), new GiftAction());
    }

    public function testGiftRuleMatchesOnlyItsOwnGiftLines(): void
    {
        [$combine] = $this->actionsRoot(7, GiftAction::FREE);

        $this->assertTrue($this->plugin->afterValidate($combine, false, $this->item(7)));
        $this->assertFalse($this->plugin->afterValidate($combine, true, $this->item(8)));
        $this->assertFalse($this->plugin->afterValidate($combine, true, $this->item(null)));
    }

    public function testOtherRulesNeverMatchGiftLines(): void
    {
        [$combine] = $this->actionsRoot(3, 'by_percent');

        $this->assertFalse($this->plugin->afterValidate($combine, true, $this->item(7)));
        $this->assertTrue($this->plugin->afterValidate($combine, true, $this->item(null)));
        $this->assertFalse($this->plugin->afterValidate($combine, false, $this->item(null)));
    }

    public function testLeavesConditionsThatAreNotTheActionsRootAlone(): void
    {
        [$combine, $rule] = $this->actionsRoot(7, GiftAction::FREE);
        $other = $this->createStub(Combine::class);
        $other->method('getData')->willReturnCallback(fn ($key = '') => $key === 'rule' ? $rule : null);

        $this->assertFalse($this->plugin->afterValidate($other, false, $this->item(7)));
        $this->assertTrue($this->plugin->afterValidate($combine, true, $this->createStub(Address::class)));
    }

    /**
     * @return array{Combine, Rule}
     */
    private function actionsRoot(int $ruleId, string $action): array
    {
        $combine = $this->createStub(Combine::class);
        $rule = $this->createStub(Rule::class);
        $rule->method('getId')->willReturn($ruleId);
        $rule->method('getSimpleAction')->willReturn($action);
        $rule->method('getActions')->willReturn($combine);
        $combine->method('getData')->willReturnCallback(fn ($key = '') => $key === 'rule' ? $rule : null);

        return [$combine, $rule];
    }

    private function item(?int $giftRuleId): Item
    {
        $item = $this->createStub(Item::class);
        $option = null;
        if ($giftRuleId !== null) {
            $option = $this->createStub(Option::class);
            $option->method('getValue')->willReturn((string) $giftRuleId);
        }
        $item->method('getOptionByCode')->willReturn($option);

        return $item;
    }
}
