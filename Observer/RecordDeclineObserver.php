<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote\Item;
use UpturnStudio\Promotions\Model\GiftLineSynchronizer;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Model\ResourceModel\QuoteDecline;

/**
 * sales_quote_remove_item: a shopper removing a gift line declines its promotion, so an automatic gift is not
 * added straight back. Removals made by GiftLineSynchronizer (rule no longer met, choice replaced) also fire the
 * event and are ignored.
 */
class RecordDeclineObserver implements ObserverInterface
{
    /**
     * @param GiftLine $giftLine
     * @param QuoteDecline $quoteDecline
     * @param GiftLineSynchronizer $synchronizer
     */
    public function __construct(
        private readonly GiftLine $giftLine,
        private readonly QuoteDecline $quoteDecline,
        private readonly GiftLineSynchronizer $synchronizer
    ) {
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $item = $observer->getEvent()->getData('quote_item');
        if (!$item instanceof Item || $this->synchronizer->isRunning()) {
            return;
        }
        $ruleId = $this->giftLine->getRuleId($item);
        $quoteId = (int) $item->getQuoteId();
        if ($ruleId !== null && $quoteId) {
            $this->quoteDecline->add($quoteId, $ruleId);
        }
    }
}
