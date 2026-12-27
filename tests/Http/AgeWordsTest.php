<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\AgeWords;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgeWords::class)]
final class AgeWordsTest extends EngineTestCase
{
    #[TestWith(['30 seconds', 60])]
    #[TestWith(['59 minutes', 3600])]
    #[TestWith(['90 minutes', 7200])]
    #[TestWith(['30 hours', 172800])]
    public function test_the_words_hold_until_the_next_minute_hour_or_day_of_the_age(string $age, int $seconds): void
    {
        $this->freezeSecond();

        $moment = CarbonImmutable::now()->sub($age);

        $this->assertEquals($moment->addSeconds($seconds), AgeWords::agoHoldsUntil($moment));
    }

    public function test_a_count_of_minutes_holds_a_minute_also_after_an_hour(): void
    {
        $this->freezeSecond();

        $moment = CarbonImmutable::now()->subSeconds(5430);

        $this->assertEquals($moment->addMinutes(91), AgeWords::minutesHoldUntil($moment));
    }
}
