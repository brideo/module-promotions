<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Model\GiftLineSynchronizer;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Model\ResourceModel\QuoteDecline;
use UpturnStudio\Promotions\Observer\RecordDeclineObserver;

#[CoversClass(RecordDeclineObserver::class)]
#[AllowMockObjectsWithoutExpectations] // the item partial mock only bypasses the model constructor
class RecordDeclineObserverTest extends TestCase
{
    public function testShopperRemovingAGiftDeclinesItsPromotion(): void
    {
        $decline = $this->createMock(QuoteDecline::class);
        $decline->expects($this->once())->method('add')->with(42, 7);

        $this->observer($decline, false)->execute($this->event($this->item(7)));
    }

    public function testRemovalsByTheSynchronizerAreNotDeclines(): void
    {
        $decline = $this->createMock(QuoteDecline::class);
        $decline->expects($this->never())->method('add');

        $this->observer($decline, true)->execute($this->event($this->item(7)));
    }

    public function testRemovingAPaidLineIsNotADecline(): void
    {
        $decline = $this->createMock(QuoteDecline::class);
        $decline->expects($this->never())->method('add');

        $this->observer($decline, false)->execute($this->event($this->item(null)));
    }

    private function observer(QuoteDecline $decline, bool $syncRunning): RecordDeclineObserver
    {
        $synchronizer = $this->createStub(GiftLineSynchronizer::class);
        $synchronizer->method('isRunning')->willReturn($syncRunning);

        return new RecordDeclineObserver(new GiftLine(), $decline, $synchronizer);
    }

    private function item(?int $giftRuleId): Item
    {
        $item = $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getOptionByCode'])
            ->getMock();
        $option = null;
        if ($giftRuleId !== null) {
            $option = $this->createStub(Option::class);
            $option->method('getValue')->willReturn((string) $giftRuleId);
        }
        $item->method('getOptionByCode')->willReturn($option);
        $item->setData('quote_id', 42);

        return $item;
    }

    private function event(Item $item): Observer
    {
        return new Observer(['event' => new Event(['quote_item' => $item])]);
    }
}
