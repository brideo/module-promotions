<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\SalesRule\Model\Rule;
use UpturnStudio\Promotions\Model\GiftAction;
use UpturnStudio\Promotions\Model\RuleGiftConfigRepository;

/**
 * salesrule_rule_save_after: saves the gift settings posted with the rule form.
 *
 * Runs inside the rule's save transaction, so invalid gift settings roll the rule back and the admin sees the
 * error. Saves through the REST repository carry no form data and are handled by RuleRepositoryPlugin.
 */
class SaveRuleGiftConfigObserver implements ObserverInterface
{
    public const POST_KEY = 'upturn_gift_config';

    /**
     * @param RuleGiftConfigRepository $ruleGiftConfigRepository
     * @param GiftAction $giftAction
     */
    public function __construct(
        private readonly RuleGiftConfigRepository $ruleGiftConfigRepository,
        private readonly GiftAction $giftAction
    ) {
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        /** @var Rule $rule */
        $rule = $observer->getEvent()->getData('rule');
        $ruleId = (int) $rule->getId();
        if (!$ruleId) {
            return;
        }
        if (!$this->giftAction->isGiftAction((string) $rule->getSimpleAction())) {
            $this->ruleGiftConfigRepository->deleteByRuleId($ruleId);
            return;
        }
        $posted = $rule->getData(self::POST_KEY);
        if (!is_array($posted)) {
            return;
        }
        $this->ruleGiftConfigRepository->save($ruleId, $this->ruleGiftConfigRepository->fromArray($posted));
    }
}
