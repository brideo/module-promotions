<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\Quote;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use UpturnStudio\Promotions\Model\GiftLineSynchronizer;

/**
 * Syncs gift lines after every cart save.
 *
 * Every way of changing a cart (REST, GraphQL, the Luma cart, coupons, address changes, login merges) ends with
 * a repository save, and the save handler collects totals first, so the eligibility check sees current totals.
 * When the sync changes a line the cart is collected and saved once more, giving new gift lines their IDs before
 * the response is built.
 */
class SyncGiftLinesPlugin
{
    /**
     * @var bool True during the re-save after a sync.
     */
    private bool $saving = false;

    /**
     * @param GiftLineSynchronizer $synchronizer
     */
    public function __construct(
        private readonly GiftLineSynchronizer $synchronizer
    ) {
    }

    /**
     * Sync and re-save when gift lines changed.
     *
     * @param CartRepositoryInterface $subject
     * @param mixed $result save() returns nothing.
     * @param CartInterface $quote
     * @return mixed
     */
    public function afterSave(CartRepositoryInterface $subject, $result, CartInterface $quote)
    {
        if ($this->saving || !$quote instanceof Quote || $this->synchronizer->isRunning()) {
            return $result;
        }
        if (!$this->synchronizer->sync($quote)) {
            return $result;
        }
        $this->saving = true;
        try {
            $quote->setTotalsCollectedFlag(false);
            $subject->save($quote);
        } finally {
            $this->saving = false;
        }

        return $result;
    }
}
