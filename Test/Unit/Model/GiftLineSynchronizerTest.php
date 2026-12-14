<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use Magento\SalesRule\Model\Rule;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use UpturnStudio\Promotions\Model\Data\RuleGift;
use UpturnStudio\Promotions\Model\Data\RuleGiftConfig;
use UpturnStudio\Promotions\Model\EligibilityResolver;
use UpturnStudio\Promotions\Model\GiftLineSynchronizer;
use UpturnStudio\Promotions\Model\Quote\GiftLine;
use UpturnStudio\Promotions\Model\ResourceModel\QuoteDecline;
use UpturnStudio\Promotions\Model\RuleGiftConfigRepository;
use UpturnStudio\Promotions\Model\SelectionMode;

#[CoversClass(GiftLineSynchronizer::class)]
#[AllowMockObjectsWithoutExpectations] // shared setUp collaborators; each test sets expectations on the ones it checks
class GiftLineSynchronizerTest extends TestCase
{
    private const RULE_ID = 7;

    /** @var array<int, Rule> */
    private array $eligible = [];

    /** @var array<int, RuleGiftConfig> */
    private array $configs = [];

    /** @var int[] */
    private array $declined = [];

    private QuoteDecline&MockObject $quoteDecline;
    private ProductRepositoryInterface&MockObject $productRepository;
    private GiftLineSynchronizer $synchronizer;
    private Address&MockObject $address;

    protected function setUp(): void
    {
        $resolver = $this->createStub(EligibilityResolver::class);
        $resolver->method('resolve')->willReturnCallback(fn () => $this->eligible);
        $configRepository = $this->createStub(RuleGiftConfigRepository::class);
        $configRepository->method('getByRuleIds')->willReturnCallback(
            fn (array $ids) => array_intersect_key($this->configs, array_flip($ids))
        );
        $configRepository->method('getByRuleId')->willReturnCallback(fn (int $id) => $this->configs[$id] ?? null);
        $this->quoteDecline = $this->createMock(QuoteDecline::class);
        $this->quoteDecline->method('getRuleIds')->willReturnCallback(fn () => $this->declined);
        $this->productRepository = $this->createMock(ProductRepositoryInterface::class);
        $this->address = $this->createMock(Address::class);

        $this->synchronizer = new GiftLineSynchronizer(
            $resolver,
            $configRepository,
            new GiftLine(),
            $this->quoteDecline,
            $this->productRepository,
            $this->createStub(LoggerInterface::class)
        );
    }

    public function testAllModeAddsEveryGiftWithTheRuleFlag(): void
    {
        $this->givenEligibleRule(SelectionMode::ALL, ['GIFT-A' => 1.0, 'GIFT-B' => 2.0]);
        $quote = $this->quote([]);
        $this->address->expects($this->once())->method('unsetData')->with('cached_items_all');
        $added = [];
        $quote->method('addProduct')->willReturnCallback(
            function (Product $product, $request) use (&$added) {
                $added[$product->getSku()] = $request->getQty();

                return $this->createStub(Item::class);
            }
        );
        $this->productRepository->method('get')->willReturnCallback(fn (string $sku) => $this->product($sku));

        $this->assertTrue($this->synchronizer->sync($quote));
        $this->assertSame(['GIFT-A' => 1.0, 'GIFT-B' => 2.0], $added);
    }

    public function testAllModeSkipsDeclinedRulesAndUnsalableGifts(): void
    {
        $this->givenEligibleRule(SelectionMode::ALL, ['GIFT-A' => 1.0]);
        $quote = $this->quote([]);
        $quote->expects($this->never())->method('addProduct');
        $this->address->expects($this->never())->method('unsetData');
        $this->productRepository->method('get')->willReturn($this->product('GIFT-A', false));

        $this->assertFalse($this->synchronizer->sync($quote), 'unsalable gift is skipped');

        $this->declined = [self::RULE_ID];
        $this->assertFalse($this->synchronizer->sync($quote), 'declined rule is skipped');
    }

    public function testRemovesGiftLinesWhoseRuleNoLongerQualifies(): void
    {
        $line = $this->line('GIFT-A', self::RULE_ID, 1.0);
        $quote = $this->quote([$line, $this->line('PAID', null, 1.0)]);
        $quote->expects($this->once())->method('deleteItem')->with($line);

        $this->assertTrue($this->synchronizer->sync($quote));
    }

    public function testResetsAGiftLineToTheConfiguredQuantity(): void
    {
        $this->givenEligibleRule(SelectionMode::ALL, ['GIFT-A' => 1.0]);
        $line = $this->line('GIFT-A', self::RULE_ID, 3.0);
        $line->expects($this->once())->method('setQty')->with(1.0);
        $quote = $this->quote([$line]);
        $quote->expects($this->never())->method('addProduct');

        $this->assertTrue($this->synchronizer->sync($quote));
    }

    public function testChoiceModesAddNothingAndTrimLinesOverTheLimit(): void
    {
        $this->givenEligibleRule(SelectionMode::SINGLE, ['GIFT-A' => 1.0, 'GIFT-B' => 1.0]);
        $lineB = $this->line('GIFT-B', self::RULE_ID, 1.0);
        $quote = $this->quote([$this->line('GIFT-A', self::RULE_ID, 1.0), $lineB]);
        $quote->expects($this->never())->method('addProduct');
        $quote->expects($this->once())->method('deleteItem')->with($lineB);

        $this->assertTrue($this->synchronizer->sync($quote));
    }

    public function testSelectGiftsReplacesTheChoiceAndClearsTheDecline(): void
    {
        $this->givenEligibleRule(SelectionMode::SINGLE, ['GIFT-A' => 1.0, 'GIFT-B' => 1.0]);
        $lineA = $this->line('GIFT-A', self::RULE_ID, 1.0);
        $quote = $this->quote([$lineA]);
        $quote->expects($this->once())->method('deleteItem')->with($lineA);
        $quote->expects($this->once())->method('addProduct')->willReturn($this->createStub(Item::class));
        $this->productRepository->method('get')->willReturn($this->product('GIFT-B'));
        $this->quoteDecline->expects($this->once())->method('remove')->with(42, self::RULE_ID);

        $this->synchronizer->selectGifts($quote, self::RULE_ID, ['GIFT-B']);
    }

    public function testSelectGiftsRejectsAProductThatIsNotAGift(): void
    {
        $this->givenEligibleRule(SelectionMode::MULTIPLE, ['GIFT-A' => 1.0], 2);

        $this->expectException(InputException::class);
        $this->synchronizer->selectGifts($this->quote([]), self::RULE_ID, ['OTHER']);
    }

    public function testSelectGiftsRejectsTooManyChoices(): void
    {
        $this->givenEligibleRule(SelectionMode::MULTIPLE, ['GIFT-A' => 1.0, 'GIFT-B' => 1.0, 'GIFT-C' => 1.0], 2);

        $this->expectException(InputException::class);
        $this->synchronizer->selectGifts($this->quote([]), self::RULE_ID, ['GIFT-A', 'GIFT-B', 'GIFT-C']);
    }

    public function testSelectGiftsRejectsAPromotionTheCartDoesNotQualifyFor(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->synchronizer->selectGifts($this->quote([]), self::RULE_ID, ['GIFT-A']);
    }

    public function testDeclineRemovesTheGiftsAndRecordsTheDecline(): void
    {
        $this->givenEligibleRule(SelectionMode::ALL, ['GIFT-A' => 1.0]);
        $line = $this->line('GIFT-A', self::RULE_ID, 1.0);
        $quote = $this->quote([$line, $this->line('PAID', null, 1.0)]);
        $quote->expects($this->once())->method('deleteItem')->with($line);
        $this->quoteDecline->expects($this->once())->method('add')->with(42, self::RULE_ID);

        $this->synchronizer->decline($quote, self::RULE_ID);
    }

    public function testDeclineRejectsAPromotionTheCartDoesNotQualifyFor(): void
    {
        $this->quoteDecline->expects($this->never())->method('add');

        $this->expectException(NoSuchEntityException::class);
        $this->synchronizer->decline($this->quote([]), 99999);
    }

    /**
     * @param array<string, float> $qtyBySku
     */
    private function givenEligibleRule(string $mode, array $qtyBySku, ?int $maxChoices = null): void
    {
        $this->eligible = [self::RULE_ID => $this->createStub(Rule::class)];
        $extensionFactory = $this->createStub(ExtensionAttributesFactory::class);
        $attributeFactory = $this->createStub(AttributeValueFactory::class);
        $gifts = [];
        foreach ($qtyBySku as $sku => $qty) {
            $gifts[] = new RuleGift($extensionFactory, $attributeFactory, ['sku' => $sku, 'qty' => $qty]);
        }
        $this->configs = [self::RULE_ID => new RuleGiftConfig($extensionFactory, $attributeFactory, [
            'selection_mode' => $mode,
            'max_choices' => $maxChoices,
            'gifts' => $gifts,
        ])];
    }

    /**
     * @param Item[] $items
     */
    private function quote(array $items): Quote&MockObject
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAllVisibleItems', 'deleteItem', 'addProduct', 'getStoreId', 'getId', 'getAllAddresses'])
            ->getMock();
        $quote->setData('is_active', 1);
        $quote->method('getAllVisibleItems')->willReturn($items);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('getId')->willReturn(42);
        $quote->method('getAllAddresses')->willReturn([$this->address]);

        return $quote;
    }

    private function line(string $sku, ?int $giftRuleId, float $qty): Item&MockObject
    {
        $item = $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getOptionByCode', 'getSku', 'setQty'])
            ->getMock();
        $option = null;
        if ($giftRuleId !== null) {
            $option = $this->createStub(Option::class);
            $option->method('getValue')->willReturn((string) $giftRuleId);
        }
        $item->method('getOptionByCode')->willReturn($option);
        $item->method('getSku')->willReturn($sku);
        $item->setData('qty', $qty);

        return $item;
    }

    private function product(string $sku, bool $salable = true): Product&MockObject
    {
        $product = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isSalable', 'getSku', 'addCustomOption'])
            ->getMock();
        $product->method('isSalable')->willReturn($salable);
        $product->method('getSku')->willReturn($sku);
        if ($salable) {
            $product->expects($this->once())->method('addCustomOption')
                ->with(GiftLine::OPTION_CODE, (string) self::RULE_ID);
        }

        return $product;
    }
}
