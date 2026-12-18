<?php

namespace Tests\Unit;

use App\Cpn\Pylon;
use PHPUnit\Framework\TestCase;

class PylonTest extends TestCase
{
    private const LIMITS = ['pb95' => 5.82, 'pb98' => 5.92, 'on' => 6.00, 'lpg' => null];

    public function test_cents_per_liter_is_subtracted_from_the_limit(): void
    {
        $result = Pylon::calculate(['pb98'], 'cents_per_liter', 30, self::LIMITS);

        $this->assertSame([['fuel' => 'pb98', 'max' => 5.92, 'price' => 5.62]], $result['rows']);
        $this->assertSame([], $result['uncovered']);
    }

    public function test_percent_is_applied_and_rounded_to_two_decimals(): void
    {
        $result = Pylon::calculate(['pb95', 'on'], 'percent', 5, self::LIMITS);

        $this->assertSame([5.53, 5.7], array_column($result['rows'], 'price'));
    }

    public function test_fuels_without_a_limit_are_reported_not_priced(): void
    {
        $result = Pylon::calculate(['pb95', 'on-premium', 'lpg', 'adblue'], 'cents_per_liter', 10, self::LIMITS);

        $this->assertSame(['pb95'], array_column($result['rows'], 'fuel'));
        $this->assertSame(['on-premium', 'lpg', 'adblue'], $result['uncovered']);
    }

    public function test_fuel_with_null_limit_in_todays_row_is_uncovered(): void
    {
        $result = Pylon::calculate(['pb98'], 'percent', 5, ['pb98' => null]);

        $this->assertSame([], $result['rows']);
        $this->assertSame(['pb98'], $result['uncovered']);
    }

    public function test_unsupported_types_and_values_give_no_rows(): void
    {
        foreach ([['fixed_price', 5.5], ['points', 100], ['cents_per_liter', 0], ['cents_per_liter', null], ['cents_per_liter', -5], ['percent', 'abc'], [null, 10]] as [$type, $value]) {
            $this->assertSame(['rows' => [], 'uncovered' => []], Pylon::calculate(['pb95'], $type, $value, self::LIMITS), (string) $type.$value);
        }
    }

    public function test_non_positive_prices_are_skipped(): void
    {
        $this->assertSame([], Pylon::calculate(['pb95'], 'cents_per_liter', 600, self::LIMITS)['rows']);
        $this->assertSame([], Pylon::calculate(['pb95'], 'percent', 100, self::LIMITS)['rows']);
    }
}
