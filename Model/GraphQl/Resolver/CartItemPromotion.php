<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\GraphQl\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote\Item;
use UpturnStudio\Promotions\Model\CartPromotionProvider;
use UpturnStudio\Promotions\Model\GraphQl\OutputFormatter;

/**
 * Resolves CartItemInterface.promotion: the rule that added a gift line, or null for a normal line.
 */
class CartItemPromotion implements ResolverInterface
{
    /**
     * @param CartPromotionProvider $cartPromotionProvider
     * @param OutputFormatter $outputFormatter
     */
    public function __construct(
        private readonly CartPromotionProvider $cartPromotionProvider,
        private readonly OutputFormatter $outputFormatter
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $item = $value['model'] ?? null;
        if (!$item instanceof Item) {
            return null;
        }
        $promoItem = $this->cartPromotionProvider->getPromoItem($item);
        if ($promoItem === null) {
            return null;
        }

        return $this->outputFormatter->formatPromoItem(
            $promoItem,
            (string) $item->getQuote()->getQuoteCurrencyCode()
        );
    }
}
