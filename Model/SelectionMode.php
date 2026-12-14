<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * How the shopper gets the gifts of a rule.
 */
class SelectionMode implements OptionSourceInterface
{
    /** Every gift is added automatically. */
    public const ALL = 'all';
    /** The shopper chooses one gift (radio). */
    public const SINGLE = 'single';
    /** The shopper chooses up to max_choices gifts. */
    public const MULTIPLE = 'multiple';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::ALL, 'label' => __('Add all gifts automatically')],
            ['value' => self::SINGLE, 'label' => __('Shopper chooses one gift')],
            ['value' => self::MULTIPLE, 'label' => __('Shopper chooses up to the maximum')],
        ];
    }
}
