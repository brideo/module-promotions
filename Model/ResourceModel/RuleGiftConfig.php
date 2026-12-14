<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Reads and writes upturn_promotions_rule and upturn_promotions_rule_gift.
 */
class RuleGiftConfig extends AbstractDb
{
    public const GIFT_TABLE = 'upturn_promotions_rule_gift';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init('upturn_promotions_rule', 'rule_id');
    }

    /**
     * Gift settings for several rules.
     *
     * @param int[] $ruleIds
     * @return array<int,array{selection_mode:string,max_choices:int|null,gifts:list<array{sku:string,qty:float,sort_order:int}>}>
     */
    public function loadByRuleIds(array $ruleIds): array
    {
        $ruleIds = array_values(array_unique(array_map('intval', $ruleIds)));
        if ($ruleIds === []) {
            return [];
        }
        $connection = $this->getConnection();
        $result = [];
        $rows = $connection->fetchAll(
            $connection->select()->from($this->getMainTable())->where('rule_id IN (?)', $ruleIds)
        );
        foreach ($rows as $row) {
            $result[(int) $row['rule_id']] = [
                'selection_mode' => (string) $row['selection_mode'],
                'max_choices' => $row['max_choices'] === null ? null : (int) $row['max_choices'],
                'gifts' => [],
            ];
        }
        $gifts = $connection->fetchAll(
            $connection->select()
                ->from($this->getTable(self::GIFT_TABLE), ['rule_id', 'sku', 'qty', 'sort_order'])
                ->where('rule_id IN (?)', $ruleIds)
                ->order(['rule_id ASC', 'sort_order ASC', 'gift_id ASC'])
        );
        foreach ($gifts as $gift) {
            $ruleId = (int) $gift['rule_id'];
            if (!isset($result[$ruleId])) {
                continue;
            }
            $result[$ruleId]['gifts'][] = [
                'sku' => (string) $gift['sku'],
                'qty' => (float) $gift['qty'],
                'sort_order' => (int) $gift['sort_order'],
            ];
        }

        return $result;
    }

    /**
     * Replace a rule's gift settings.
     *
     * @param int $ruleId
     * @param string $selectionMode
     * @param int|null $maxChoices
     * @param list<array{sku:string,qty:float,sort_order:int}> $gifts
     * @return void
     */
    public function replace(int $ruleId, string $selectionMode, ?int $maxChoices, array $gifts): void
    {
        $connection = $this->getConnection();
        $connection->beginTransaction();
        try {
            $connection->insertOnDuplicate(
                $this->getMainTable(),
                ['rule_id' => $ruleId, 'selection_mode' => $selectionMode, 'max_choices' => $maxChoices],
                ['selection_mode', 'max_choices']
            );
            $connection->delete($this->getTable(self::GIFT_TABLE), ['rule_id = ?' => $ruleId]);
            $rows = [];
            foreach ($gifts as $gift) {
                $rows[] = [
                    'rule_id' => $ruleId,
                    'sku' => $gift['sku'],
                    'qty' => $gift['qty'],
                    'sort_order' => $gift['sort_order'],
                ];
            }
            if ($rows !== []) {
                $connection->insertMultiple($this->getTable(self::GIFT_TABLE), $rows);
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    /**
     * Remove a rule's gift settings.
     *
     * @param int $ruleId
     * @return void
     */
    public function deleteByRuleId(int $ruleId): void
    {
        $connection = $this->getConnection();
        $connection->delete($this->getTable(self::GIFT_TABLE), ['rule_id = ?' => $ruleId]);
        $connection->delete($this->getMainTable(), ['rule_id = ?' => $ruleId]);
    }
}
