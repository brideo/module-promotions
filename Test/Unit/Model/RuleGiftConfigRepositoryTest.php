<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Api\Data\RuleGiftConfigInterfaceFactory;
use UpturnStudio\Promotions\Api\Data\RuleGiftInterfaceFactory;
use UpturnStudio\Promotions\Model\Data\RuleGift;
use UpturnStudio\Promotions\Model\Data\RuleGiftConfig;
use UpturnStudio\Promotions\Model\ResourceModel\RuleGiftConfig as RuleGiftConfigResource;
use UpturnStudio\Promotions\Model\RuleGiftConfigRepository;
use UpturnStudio\Promotions\Model\SelectionMode;

#[CoversClass(RuleGiftConfigRepository::class)]
class RuleGiftConfigRepositoryTest extends TestCase
{
    private RuleGiftConfigResource&MockObject $resource;
    private RuleGiftConfigRepository $repository;

    protected function setUp(): void
    {
        $extensionFactory = $this->createStub(ExtensionAttributesFactory::class);
        $attributeFactory = $this->createStub(AttributeValueFactory::class);
        $configFactory = $this->createStub(RuleGiftConfigInterfaceFactory::class);
        $configFactory->method('create')->willReturnCallback(
            fn () => new RuleGiftConfig($extensionFactory, $attributeFactory)
        );
        $giftFactory = $this->createStub(RuleGiftInterfaceFactory::class);
        $giftFactory->method('create')->willReturnCallback(fn () => new RuleGift($extensionFactory, $attributeFactory));
        $productRepository = $this->createStub(ProductRepositoryInterface::class);
        $productRepository->method('get')->willReturnCallback(function (string $sku) {
            if ($sku === 'MISSING') {
                throw new NoSuchEntityException(__('missing'));
            }
            $product = $this->createStub(ProductInterface::class);
            $product->method('getTypeId')->willReturn($sku === 'CONFIGURABLE' ? 'configurable' : 'simple');

            return $product;
        });
        $this->resource = $this->createMock(RuleGiftConfigResource::class);

        $this->repository = new RuleGiftConfigRepository(
            $this->resource,
            $configFactory,
            $giftFactory,
            $productRepository
        );
    }

    public function testSavesTrimmedUniqueGiftsFromTheAdminForm(): void
    {
        $this->resource->expects($this->once())->method('replace')->with(
            5,
            SelectionMode::MULTIPLE,
            2,
            [
                ['sku' => 'GIFT-A', 'qty' => 1.0, 'sort_order' => 0],
                ['sku' => 'GIFT-B', 'qty' => 2.0, 'sort_order' => 1],
            ]
        );

        $this->repository->save(5, $this->repository->fromArray([
            'selection_mode' => SelectionMode::MULTIPLE,
            'max_choices' => '2',
            'gifts' => [
                ['sku' => ' GIFT-A ', 'qty' => '', 'record_id' => 0, 'initialize' => 'true'],
                ['sku' => 'GIFT-B', 'qty' => '2', 'sort_order' => '1'],
                ['sku' => 'GIFT-A', 'qty' => '3'],
                ['sku' => ''],
            ],
        ]));
    }

    public function testMaxChoicesIsOnlyKeptForMultipleMode(): void
    {
        $this->resource->expects($this->once())->method('replace')
            ->with(5, SelectionMode::SINGLE, null, $this->anything());

        $this->repository->save(5, $this->repository->fromArray([
            'selection_mode' => SelectionMode::SINGLE,
            'max_choices' => '3',
            'gifts' => [['sku' => 'GIFT-A', 'qty' => 1]],
        ]));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidConfigs(): array
    {
        return [
            'no gifts' => [['selection_mode' => SelectionMode::ALL, 'gifts' => []]],
            'unknown mode' => [['selection_mode' => 'some', 'gifts' => [['sku' => 'GIFT-A']]]],
            'missing product' => [['selection_mode' => SelectionMode::ALL, 'gifts' => [['sku' => 'MISSING']]]],
            'configurable product' => [['selection_mode' => SelectionMode::ALL, 'gifts' => [['sku' => 'CONFIGURABLE']]]],
            'zero qty' => [['selection_mode' => SelectionMode::ALL, 'gifts' => [['sku' => 'GIFT-A', 'qty' => '0']]]],
            'multiple without a limit' => [['selection_mode' => SelectionMode::MULTIPLE, 'gifts' => [['sku' => 'GIFT-A']]]],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('invalidConfigs')]
    public function testRejectsInvalidSettings(array $data): void
    {
        $this->resource->expects($this->never())->method('replace');

        $this->expectException(InputException::class);
        $this->repository->save(5, $this->repository->fromArray($data));
    }
}
