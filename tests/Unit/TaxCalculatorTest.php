<?php

namespace Tests\Unit;

use App\Services\TaxCalculator;
use PHPUnit\Framework\TestCase;

class TaxCalculatorTest extends TestCase
{
    public function test_every_province_breakdown_adds_up_to_its_rate(): void
    {
        $tax = new TaxCalculator;

        foreach (array_keys(TaxCalculator::RATES) as $province) {
            $this->assertEqualsWithDelta($tax->rate($province), array_sum(array_column($tax->breakdown(10000, $province), 'rate')), 0.0001, $province);
        }
    }

    public function test_amounts_names_and_countries(): void
    {
        $tax = new TaxCalculator;

        $this->assertSame(1300, $tax->taxInCents(10000, 'ON'));
        $this->assertSame(1498, $tax->taxInCents(10000, 'QC'));
        $this->assertSame(0, $tax->taxInCents(-500, 'BC'));
        $this->assertNull($tax->provinceCode('Texas'));
        $this->assertNull($tax->provinceCode(null));
        $this->assertTrue($tax->isCanada(''));
        $this->assertTrue($tax->isCanada(' Canada '));
        $this->assertFalse($tax->isCanada('US'));
    }
}
