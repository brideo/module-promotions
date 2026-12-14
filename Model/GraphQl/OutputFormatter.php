<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\GraphQl;

use UpturnStudio\Promotions\Api\Data\CartPromotionInterface;
use UpturnStudio\Promotions\Api\Data\PromoItemInterface;

/**
 * Shapes service contract results as the GraphQL output types.
 */
class OutputFormatter
{
    /**
     * CartPromotion output.
     *
     * @param CartPromotionInterface $promotion
     * @param string $currency
     * @return array<string, mixed>
     */
    public function formatPromotion(CartPromotionInterface $promotion, string $currency): array
    {
        $options = [];
        foreach ($promotion->getOptions() as $option) {
            $options[] = [
                'sku' => $option->getSku(),
                'name' => $option->getName(),
                'quantity' => $option->getQty(),
                'original_price' => ['value' => $option->getOriginalPrice(), 'currency' => $currency],
                'promo_price' => ['value' => $option->getPromoPrice(), 'currency' => $currency],
                'is_salable' => $option->getIsSalable(),
                'is_selected' => $option->getIsSelected(),
                'image_url' => $option->getImageUrl(),
            ];
        }

        return [
            'rule_id' => $promotion->getRuleId(),
            'label' => $promotion->getLabel(),
            'status' => strtoupper($promotion->getStatus()),
            'action' => strtoupper($promotion->getAction()),
            'value' => $promotion->getValue(),
            'selection_mode' => strtoupper($promotion->getSelectionMode()),
            'max_choices' => $promotion->getMaxChoices(),
            'options' => $options,
        ];
    }

    /**
     * CartItemPromotion output.
     *
     * @param PromoItemInterface $promoItem
     * @param string $currency
     * @return array<string, mixed>
     */
    public function formatPromoItem(PromoItemInterface $promoItem, string $currency): array
    {
        return [
            'rule_id' => $promoItem->getRuleId(),
            'label' => $promoItem->getLabel(),
            'original_price' => ['value' => $promoItem->getOriginalPrice(), 'currency' => $currency],
        ];
    }
}
