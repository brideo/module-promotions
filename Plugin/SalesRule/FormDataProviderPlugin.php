<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\SalesRule;

use Magento\SalesRule\Model\Rule\DataProvider;
use UpturnStudio\Promotions\Model\SelectionMode;
use UpturnStudio\Promotions\Model\RuleGiftConfigRepository;
use UpturnStudio\Promotions\Observer\SaveRuleGiftConfigObserver;

/**
 * Loads the gift settings into the cart price rule form.
 */
class FormDataProviderPlugin
{
    /**
     * @param RuleGiftConfigRepository $ruleGiftConfigRepository
     */
    public function __construct(
        private readonly RuleGiftConfigRepository $ruleGiftConfigRepository
    ) {
    }

    /**
     * Add upturn_gift_config to each rule's form data.
     *
     * @param DataProvider $subject
     * @param array|null $result
     * @return array|null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetData(DataProvider $subject, $result)
    {
        if (!is_array($result)) {
            return $result;
        }
        $configs = $this->ruleGiftConfigRepository->getByRuleIds(array_filter(array_keys($result)));
        foreach ($result as $ruleId => $data) {
            if (!is_array($data) || isset($data[SaveRuleGiftConfigObserver::POST_KEY])) {
                continue;
            }
            $config = $configs[(int) $ruleId] ?? null;
            $result[$ruleId][SaveRuleGiftConfigObserver::POST_KEY] = $config
                ? $this->ruleGiftConfigRepository->toArray($config)
                : ['selection_mode' => SelectionMode::ALL, 'max_choices' => null, 'gifts' => []];
        }

        return $result;
    }
}
