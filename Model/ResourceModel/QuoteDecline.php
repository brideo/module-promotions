<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\ResourceModel;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Promotions a shopper declined on a cart, so their gifts are not added back.
 */
class QuoteDecline extends AbstractDb
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init('upturn_promotions_quote_decline', 'quote_id');
    }

    /**
     * Rule IDs declined on a cart.
     *
     * @param int $quoteId
     * @return int[]
     */
    public function getRuleIds(int $quoteId): array
    {
        $connection = $this->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()->from($this->getMainTable(), ['rule_id'])->where('quote_id = ?', $quoteId)
        ));
    }

    /**
     * Record that the shopper declined a rule's gifts. Does nothing when the rule no longer exists.
     *
     * @param int $quoteId
     * @param int $ruleId
     * @return void
     */
    public function add(int $quoteId, int $ruleId): void
    {
        // Insert from salesrule so a rule deleted in the meantime is skipped instead of failing the foreign key.
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable('salesrule'), ['quote_id' => new \Zend_Db_Expr((string) $quoteId), 'rule_id'])
            ->where('rule_id = ?', $ruleId);
        $connection->query($connection->insertFromSelect(
            $select,
            $this->getMainTable(),
            ['quote_id', 'rule_id'],
            AdapterInterface::INSERT_ON_DUPLICATE
        ));
    }

    /**
     * Forget a decline, for example when the shopper chooses gifts after all.
     *
     * @param int $quoteId
     * @param int $ruleId
     * @return void
     */
    public function remove(int $quoteId, int $ruleId): void
    {
        $this->getConnection()->delete(
            $this->getMainTable(),
            ['quote_id = ?' => $quoteId, 'rule_id = ?' => $ruleId]
        );
    }
}
