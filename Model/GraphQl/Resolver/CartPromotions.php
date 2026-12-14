<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\GraphQl\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote;
use UpturnStudio\Promotions\Model\CartPromotionProvider;
use UpturnStudio\Promotions\Model\GraphQl\OutputFormatter;

/**
 * Resolves Cart.available_promotions: the gift promotions the cart qualifies for.
 */
class CartPromotions implements ResolverInterface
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
        $quote = $value['model'] ?? null;
        if (!$quote instanceof Quote) {
            throw new GraphQlInputException(__('"model" value should be specified'));
        }
        $currency = (string) $quote->getQuoteCurrencyCode();

        return array_map(
            fn ($promotion) => $this->outputFormatter->formatPromotion($promotion, $currency),
            $this->cartPromotionProvider->getForQuote($quote)
        );
    }
}
