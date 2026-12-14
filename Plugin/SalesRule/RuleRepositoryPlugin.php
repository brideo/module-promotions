<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Plugin\SalesRule;

use Magento\SalesRule\Api\Data\RuleExtensionFactory;
use Magento\SalesRule\Api\Data\RuleInterface;
use Magento\SalesRule\Api\Data\RuleSearchResultInterface;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use UpturnStudio\Promotions\Model\GiftAction;
use UpturnStudio\Promotions\Model\RuleGiftConfigRepository;

/**
 * Reads and writes the upturn_gift_config extension attribute on /V1/salesRules.
 */
class RuleRepositoryPlugin
{
    /**
     * @param RuleGiftConfigRepository $ruleGiftConfigRepository
     * @param RuleExtensionFactory $extensionFactory
     * @param GiftAction $giftAction
     */
    public function __construct(
        private readonly RuleGiftConfigRepository $ruleGiftConfigRepository,
        private readonly RuleExtensionFactory $extensionFactory,
        private readonly GiftAction $giftAction
    ) {
    }

    /**
     * Save the gift settings sent with the rule.
     *
     * @param RuleRepositoryInterface $subject
     * @param RuleInterface $result
     * @param RuleInterface $rule
     * @return RuleInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterSave(
        RuleRepositoryInterface $subject,
        RuleInterface $result,
        RuleInterface $rule
    ): RuleInterface {
        $config = $rule->getExtensionAttributes()?->getUpturnGiftConfig();
        if ($config !== null
            && $result->getRuleId()
            && $this->giftAction->isGiftAction($result->getSimpleAction())
        ) {
            $this->ruleGiftConfigRepository->save((int) $result->getRuleId(), $config);
        }

        return $this->attach([$result])[0];
    }

    /**
     * Add the gift settings to a loaded rule.
     *
     * @param RuleRepositoryInterface $subject
     * @param RuleInterface $result
     * @return RuleInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetById(RuleRepositoryInterface $subject, RuleInterface $result): RuleInterface
    {
        return $this->attach([$result])[0];
    }

    /**
     * Add the gift settings to a rule list.
     *
     * @param RuleRepositoryInterface $subject
     * @param RuleSearchResultInterface $result
     * @return RuleSearchResultInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(
        RuleRepositoryInterface $subject,
        RuleSearchResultInterface $result
    ): RuleSearchResultInterface {
        $this->attach($result->getItems());

        return $result;
    }

    /**
     * Set the extension attribute on gift rules.
     *
     * @param RuleInterface[] $rules
     * @return RuleInterface[]
     */
    private function attach(array $rules): array
    {
        $ids = [];
        foreach ($rules as $rule) {
            if ($this->giftAction->isGiftAction($rule->getSimpleAction())) {
                $ids[] = (int) $rule->getRuleId();
            }
        }
        $configs = $this->ruleGiftConfigRepository->getByRuleIds($ids);
        foreach ($rules as $rule) {
            $config = $configs[(int) $rule->getRuleId()] ?? null;
            if ($config === null) {
                continue;
            }
            $extension = $rule->getExtensionAttributes() ?? $this->extensionFactory->create();
            $extension->setUpturnGiftConfig($config);
            $rule->setExtensionAttributes($extension);
        }

        return $rules;
    }
}
