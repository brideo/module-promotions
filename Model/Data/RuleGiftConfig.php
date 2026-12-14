<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigExtensionInterface;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterface;

/**
 * The gift (Y) side of a promotion rule.
 */
class RuleGiftConfig extends AbstractExtensibleObject implements RuleGiftConfigInterface
{
    /**
     * @inheritdoc
     */
    public function getSelectionMode(): string
    {
        return (string) $this->_get(self::SELECTION_MODE);
    }

    /**
     * @inheritdoc
     */
    public function setSelectionMode(string $selectionMode): static
    {
        return $this->setData(self::SELECTION_MODE, $selectionMode);
    }

    /**
     * @inheritdoc
     */
    public function getMaxChoices(): ?int
    {
        $value = $this->_get(self::MAX_CHOICES);

        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setMaxChoices(?int $maxChoices): static
    {
        return $this->setData(self::MAX_CHOICES, $maxChoices);
    }

    /**
     * @inheritdoc
     */
    public function getGifts(): array
    {
        return (array) ($this->_get(self::GIFTS) ?? []);
    }

    /**
     * @inheritdoc
     */
    public function setGifts(array $gifts): static
    {
        return $this->setData(self::GIFTS, $gifts);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?RuleGiftConfigExtensionInterface
    {
        /** @var RuleGiftConfigExtensionInterface|null $extensionAttributes */
        $extensionAttributes = $this->_getExtensionAttributes();

        return $extensionAttributes;
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(RuleGiftConfigExtensionInterface $extensionAttributes): static
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
