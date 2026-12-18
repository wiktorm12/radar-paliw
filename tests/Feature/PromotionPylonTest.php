<?php

namespace Tests\Feature;

use App\Cpn\CpnData;
use Statamic\Facades\Entry;
use Tests\TestCase;

class PromotionPylonTest extends TestCase
{
    private const HEADING = 'Ile zapłacisz z tą promocją?';

    public function test_active_promotion_shows_price_after_discount_from_todays_limit(): void
    {
        $entry = Entry::query()->where('collection', 'promotions')->where('slug', '30-gr-l-na-bp-ultimate-98-z-bpme-od-czwartku-do-niedzieli')->first();

        if (! $entry || $entry->get('valid_to') < CpnData::today()) {
            $this->markTestSkipped('Przykładowa promocja wygasła.');
        }

        $today = CpnData::current();

        if (! $today || ! $today['pb98']) {
            $this->markTestSkipped('Brak dzisiejszego limitu benzyny 98.');
        }

        $max = number_format($today['pb98'], 2, ',', ' ');
        $price = number_format(round($today['pb98'] - 0.30, 2), 2, ',', ' ');

        $html = $this->get('/promocje/'.$entry->slug())->assertOk()->assertSee(self::HEADING)->getContent();

        $this->assertStringContainsString('>'.$price.'</span>', $html);
        $this->assertStringContainsString('data-pylon-from="'.number_format($today['pb98'], 2, '.', '').'"', $html);
        $this->assertStringContainsString('data-pylon-to="'.number_format(round($today['pb98'] - 0.30, 2), 2, '.', '').'"', $html);
        $this->assertStringContainsString($max.' zł</s>', $html);
        $this->assertStringContainsString('<time datetime="'.$today['date'].'">', $html);
        $this->assertStringContainsString('−30 gr/l', $html);
        $this->assertStringContainsString('href="/program-cpn/benzyna-98"', $html);
    }

    public function test_expired_promotion_has_no_pylon(): void
    {
        $entry = Entry::query()->where('collection', 'promotions')->where('discount_type', 'cents_per_liter')->where('valid_to', '<', CpnData::today())->first();

        if (! $entry) {
            $this->markTestSkipped('Brak zakończonej promocji z rabatem w gr/l.');
        }

        $this->get('/promocje/'.$entry->slug())->assertOk()->assertDontSee(self::HEADING);
    }

    public function test_points_promotion_has_no_pylon(): void
    {
        $entry = Entry::query()->where('collection', 'promotions')->where('discount_type', 'points')->where('valid_to', '>=', CpnData::today())->first();

        if (! $entry) {
            $this->markTestSkipped('Brak aktywnej promocji punktowej.');
        }

        $this->get('/promocje/'.$entry->slug())->assertOk()->assertDontSee(self::HEADING);
    }
}
