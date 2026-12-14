<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\GraphQl\Resolver;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use UpturnStudio\Promotions\Model\GiftLineSynchronizer;
use UpturnStudio\Promotions\Model\PromotionManagement;

/**
 * Resolves Mutation.selectCartPromotionGifts: replaces the shopper's gift choice for a promotion.
 */
class SelectCartPromotionGifts implements ResolverInterface
{
    /**
     * @param GetCartForUser $getCartForUser
     * @param GiftLineSynchronizer $synchronizer
     * @param PromotionManagement $promotionManagement
     */
    public function __construct(
        private readonly GetCartForUser $getCartForUser,
        private readonly GiftLineSynchronizer $synchronizer,
        private readonly PromotionManagement $promotionManagement
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        /** @var ContextInterface $context */
        $input = $args['input'] ?? [];
        $maskedCartId = trim((string) ($input['cart_id'] ?? ''));
        $ruleId = (int) ($input['rule_id'] ?? 0);
        $skus = array_map('strval', (array) ($input['skus'] ?? []));
        if ($maskedCartId === '' || $ruleId < 1) {
            throw new GraphQlInputException(__('Required parameters "cart_id" and "rule_id" are missing.'));
        }
        $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();
        $cart = $this->getCartForUser->execute($maskedCartId, $context->getUserId(), $storeId);
        try {
            $this->synchronizer->selectGifts($cart, $ruleId, $skus);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        } catch (InputException $e) {
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }
        $this->promotionManagement->saveCart($cart);

        return ['cart' => ['model' => $cart]];
    }
}
