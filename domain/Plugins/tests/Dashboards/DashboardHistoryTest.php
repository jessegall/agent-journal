<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dashboards;

use Carbon\CarbonImmutable;
use Domain\Plugins\Data\DashboardHistoryData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DashboardHistoryData::class)]
final class DashboardHistoryTest extends EngineTestCase
{
    public function test_the_last_number_of_a_day_is_the_one_that_is_kept(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-24 09:00:00'));
        $kept = DashboardHistoryData::from()->extendedWith(['sins' => 1725]);

        $this->travel(5)->hours();
        $kept = $kept->extendedWith(['sins' => 1700]);

        $this->travel(1)->days();
        $kept = $kept->extendedWith(['sins' => 1511]);

        $this->assertSame(['2026-12-24' => 1700, '2026-12-25' => 1511], $kept->daysOf('sins'));
        $this->assertSame([], $kept->daysOf('files'));
    }

    public function test_a_hundred_days_are_kept_and_a_name_nobody_gives_goes_with_its_last_day(): void
    {
        $kept = DashboardHistoryData::from()->extendedWith(['gone' => 1]);

        foreach (range(1, 101) as $number) {
            $this->travel(1)->days();
            $kept = $kept->extendedWith(['sins' => $number]);
        }

        $numbers = array_values($kept->daysOf('sins'));

        $this->assertSame(range(2, 101), $numbers);
        $this->assertSame(['sins'], array_keys($kept->numbers));
    }
}
