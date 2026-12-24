<?php

use App\Libraries\FeeCalculator;
use App\Libraries\Money;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class FeeCalculatorTest extends CIUnitTestCase
{
    private const FEES = [
        ['name' => 'Tuition', 'basis' => 'per_unit', 'amount' => 55000],
        ['name' => 'Laboratory fee', 'basis' => 'per_lab_unit', 'amount' => 90000],
        ['name' => 'Registration fee', 'basis' => 'fixed', 'amount' => 50000],
    ];
    private const LOAD = [['units' => 3, 'lab_units' => 1], ['units' => 3, 'lab_units' => 0]];

    public function testChargesPerUnitPerLabUnitAndFixedFees(): void
    {
        $result = (new FeeCalculator())->compute(self::LOAD, self::FEES);

        $this->assertSame(6, $result['total_units']);
        $this->assertSame([330000, 90000, 50000], array_column($result['lines'], 'amount'));
        $this->assertSame(470000, $result['total']);
        $this->assertSame(0, $result['discount']);
    }

    public function testLineIsOmittedWhenQuantityIsZero(): void
    {
        $result = (new FeeCalculator())->compute([['units' => 2, 'lab_units' => 0]], self::FEES);

        $this->assertSame(['Tuition (2 units)', 'Registration fee'], array_column($result['lines'], 'label'));
    }

    public function testDiscountAppliesToTuitionOnly(): void
    {
        $result = (new FeeCalculator())->compute(self::LOAD, self::FEES, ['Scholarship' => 50]);

        $this->assertSame(165000, $result['discount']);
        $this->assertSame(305000, $result['total']);
        $this->assertSame(-165000, $result['lines'][3]['amount']);
    }

    public function testStackedDiscountsNeverExceedTuition(): void
    {
        $result = (new FeeCalculator())->compute(self::LOAD, self::FEES, ['Scholarship' => 100, 'Cash discount' => 5]);

        $this->assertSame(330000, $result['discount']);
        $this->assertSame(140000, $result['total']);
    }

    public function testEmptyLoadCostsNothing(): void
    {
        $this->assertSame(0, (new FeeCalculator())->compute([], self::FEES)['total']);
    }

    public function testDiscountRoundsHalfUpToTheCentavo(): void
    {
        $this->assertSame(1, Money::percentOf(10, 5));
        $this->assertSame(0, Money::percentOf(9, 5));
    }

    #[DataProvider('amounts')]
    public function testMoneyParsesWithoutFloats(string $input, int $cents): void
    {
        $this->assertSame($cents, Money::toCents($input));
    }

    public static function amounts(): iterable
    {
        yield ['550', 55000];
        yield ['275.5', 27550];
        yield ['0.29', 29];
        yield ['-1.05', -105];
    }

    public function testMoneyRejectsGarbageAndExtraDecimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toCents('1.005');
    }
}
