<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * The gift (Y) side of a promotion rule.
 *
 * @api
 */
interface RuleGiftConfigInterface extends ExtensibleDataInterface
{
    public const SELECTION_MODE = 'selection_mode';
    public const MAX_CHOICES = 'max_choices';
    public const GIFTS = 'gifts';

    /**
     * Selection mode: all, single or multiple.
     *
     * @return string
     */
    public function getSelectionMode(): string;

    /**
     * Set the selection mode: all, single or multiple.
     *
     * @param string $selectionMode
     * @return $this
     */
    public function setSelectionMode(string $selectionMode): static;

    /**
     * Most gifts the shopper can choose in multiple mode.
     *
     * @return int|null
     */
    public function getMaxChoices(): ?int;

    /**
     * Set most gifts the shopper can choose in multiple mode.
     *
     * @param int|null $maxChoices
     * @return $this
     */
    public function setMaxChoices(?int $maxChoices): static;

    /**
     * Gift products.
     *
     * @return \UpturnStudio\Promotions\Api\Data\RuleGiftInterface[]
     */
    public function getGifts(): array;

    /**
     * Set gift products.
     *
     * @param \UpturnStudio\Promotions\Api\Data\RuleGiftInterface[] $gifts
     * @return $this
     */
    public function setGifts(array $gifts): static;

    /**
     * Extension attributes.
     *
     * @return \UpturnStudio\Promotions\Api\Data\RuleGiftConfigExtensionInterface|null
     */
    public function getExtensionAttributes(): ?RuleGiftConfigExtensionInterface;

    /**
     * Set extension attributes.
     *
     * @param \UpturnStudio\Promotions\Api\Data\RuleGiftConfigExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(RuleGiftConfigExtensionInterface $extensionAttributes): static;
}
