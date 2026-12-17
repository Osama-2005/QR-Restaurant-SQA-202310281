<?php
/*
 * BillCalculatorTest.php
 * Unit tests for src/services/BillCalculator.php (Smart Group Bill, risk R-03 wrong bill).
 * Added to fix the pull request that the quality gate blocked (coverage on new code was 0%).
 */
use PHPUnit\Framework\TestCase;

class BillCalculatorTest extends TestCase
{
    private const LINES = [
        ['quantity' => 2, 'unit_price' => '1.50'],   // 2 Turkish coffees
        ['quantity' => 1, 'unit_price' => '5.50'],   // 1 chicken shawarma
    ];

    public function testSubtotalMultipliesQuantityByPrice(): void
    {
        $this->assertSame(8.5, BillCalculator::subtotal(self::LINES));
    }

    public function testSubtotalOfAnEmptyOrderIsZero(): void
    {
        $this->assertSame(0.0, BillCalculator::subtotal([]));
    }

    public function testServiceChargeIsTenPercent(): void
    {
        $this->assertSame(0.85, BillCalculator::serviceCharge(8.5));
    }

    public function testTotalAddsTheServiceCharge(): void
    {
        $this->assertSame(9.35, BillCalculator::total(self::LINES));
    }

    public function testSplitEquallyWhenTheTotalDividesExactly(): void
    {
        $this->assertSame([3.0, 3.0, 3.0], BillCalculator::splitEqually(9.0, 3));
    }

    // Boundary case: 10 JOD / 3 people. The shares must still add up to exactly 10 JOD.
    public function testSplitEquallyGivesTheLeftOverToTheFirstPerson(): void
    {
        $shares = BillCalculator::splitEqually(10.0, 3);

        $this->assertSame([3.334, 3.333, 3.333], $shares);
        $this->assertEqualsWithDelta(10.0, array_sum($shares), 0.0001);
    }

    public function testSplitForOnePersonIsTheWholeTotal(): void
    {
        $this->assertSame([9.35], BillCalculator::splitEqually(9.35, 1));
    }

    public function testSplitRejectsZeroPeople(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BillCalculator::splitEqually(10.0, 0);
    }
}
