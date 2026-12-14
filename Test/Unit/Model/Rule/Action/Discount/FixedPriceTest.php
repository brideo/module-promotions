<?php
/**
 * UpturnStudio_Promotions
 */
declare(strict_types=1);

namespace UpturnStudio\Promotions\Test\Unit\Model\Rule\Action\Discount;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Rule\Action\Discount\Data;
use Magento\SalesRule\Model\Rule\Action\Discount\DataFactory;
use Magento\SalesRule\Model\Validator;
use Magento\Store\Model\Store;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UpturnStudio\Promotions\Model\Rule\Action\Discount\FixedPrice;
use UpturnStudio\Promotions\Model\Rule\Action\Discount\Free;

#[CoversClass(FixedPrice::class)]
#[CoversClass(Free::class)]
#[AllowMockObjectsWithoutExpectations] // partial mocks only bypass the models' constructors
class FixedPriceTest extends TestCase
{
    /**
     * @return array<string, array{float, float, float}>
     */
    public static function cases(): array
    {
        return [
            'sold at the fixed price' => [20.0, 5.0, 30.0],
            'fixed price above the price gives no discount' => [20.0, 25.0, 0.0],
        ];
    }

    #[DataProvider('cases')]
    public function testDiscountBringsEachUnitToTheFixedPrice(float $price, float $fixed, float $expected): void
    {
        [$validator, $dataFactory, $priceCurrency, $item] = $this->collaborators($price);
        $data = (new FixedPrice($validator, $dataFactory, $priceCurrency))
            ->calculate($this->rule($fixed), $item, 2);

        $this->assertSame($expected, (float) $data->getAmount());
        $this->assertSame($expected, (float) $data->getBaseAmount());
    }

    public function testFreeDiscountsTheWholeLine(): void
    {
        [$validator, $dataFactory, $priceCurrency, $item] = $this->collaborators(12.5);

        $data = (new Free($validator, $dataFactory, $priceCurrency))
            ->calculate($this->rule(0.0), $item, 2);

        $this->assertSame(25.0, (float) $data->getAmount());
        $this->assertSame(25.0, (float) $data->getBaseAmount());
    }

    private function rule(float $discountAmount): Rule
    {
        $rule = $this->getMockBuilder(Rule::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $rule->setData('discount_amount', $discountAmount);

        return $rule;
    }

    /**
     * @return array{Validator, DataFactory, PriceCurrencyInterface, Item}
     */
    private function collaborators(float $price): array
    {
        $validator = $this->createStub(Validator::class);
        foreach (['getItemPrice', 'getItemBasePrice', 'getItemOriginalPrice', 'getItemBaseOriginalPrice'] as $method) {
            $validator->method($method)->willReturn($price);
        }
        $dataFactory = $this->createStub(DataFactory::class);
        $dataFactory->method('create')->willReturnCallback(fn () => new Data());
        $priceCurrency = $this->createStub(PriceCurrencyInterface::class);
        $priceCurrency->method('convert')->willReturnArgument(0);
        $quote = $this->createStub(Quote::class);
        $quote->method('getStore')->willReturn($this->createStub(Store::class));
        $item = $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $item->method('getQuote')->willReturn($quote);

        return [$validator, $dataFactory, $priceCurrency, $item];
    }
}
