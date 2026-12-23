<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\RepeatKind;
use Domain\Automation\Support\Timetable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\EngineTestCase;

#[CoversClass(Timetable::class)]
final class TimetableTest extends EngineTestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('repeats')]
    public function test_a_repeat_comes_back_at_its_time(
        string $localTime,
        RepeatData $repeat,
        string $after,
        array $expected,
    ): void {
        $timetable = self::timetable($localTime, $repeat);
        $times = $timetable->nextAfter(CarbonImmutable::parse($after), 3);

        $this->assertSame($expected, self::inAmsterdam($times));
    }

    /**
     * Each repeat with the times it comes to, on the clock of Amsterdam with its distance to UTC.
     *
     * @return array<string, array{string, RepeatData, string, list<string>}>
     */
    public static function repeats(): array
    {
        return [
            'once' => [
                '2027-02-01T09:00',
                new RepeatData(),
                '2027-01-01T00:00Z',
                ['2027-02-01T09:00+01:00'],
            ],
            'every day, from its first day' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::EveryDay),
                '2027-01-01T00:00Z',
                ['2027-02-01T09:00+01:00', '2027-02-02T09:00+01:00', '2027-02-03T09:00+01:00'],
            ],
            'nine stays nine as summer time starts' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::EveryDay),
                '2027-03-27T12:00Z',
                ['2027-03-28T09:00+02:00', '2027-03-29T09:00+02:00', '2027-03-30T09:00+02:00'],
            ],
            'nine stays nine as summer time ends' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::EveryDay),
                '2027-10-30T06:00Z',
                ['2027-10-30T09:00+02:00', '2027-10-31T09:00+01:00', '2027-11-01T09:00+01:00'],
            ],
            'a time the clock skips moves on with it' => [
                '2027-02-01T02:30',
                new RepeatData(RepeatKind::EveryDay),
                '2027-03-27T12:00Z',
                ['2027-03-28T03:30+02:00', '2027-03-29T02:30+02:00', '2027-03-30T02:30+02:00'],
            ],
            'a time the clock shows twice comes once' => [
                '2027-02-01T02:30',
                new RepeatData(RepeatKind::EveryDay),
                '2027-10-30T12:00Z',
                ['2027-10-31T02:30+02:00', '2027-11-01T02:30+01:00', '2027-11-02T02:30+01:00'],
            ],
            'weekdays' => [
                '2027-02-06T09:00',
                new RepeatData(RepeatKind::Weekdays),
                '2027-01-01T00:00Z',
                ['2027-02-08T09:00+01:00', '2027-02-09T09:00+01:00', '2027-02-10T09:00+01:00'],
            ],
            'chosen days' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::ChosenDays, days: [2, 7]),
                '2027-01-01T00:00Z',
                ['2027-02-02T09:00+01:00', '2027-02-07T09:00+01:00', '2027-02-09T09:00+01:00'],
            ],
            'the 31st passes over the months without one' => [
                '2027-01-31T09:00',
                new RepeatData(RepeatKind::EveryMonth),
                '2027-02-01T00:00Z',
                ['2027-03-31T09:00+02:00', '2027-05-31T09:00+02:00', '2027-07-31T09:00+02:00'],
            ],
            'hours run on through the clock change' => [
                '2027-03-27T23:00',
                new RepeatData(RepeatKind::Hours, hours: 2),
                '2027-03-27T22:00Z',
                ['2027-03-28T01:00+01:00', '2027-03-28T04:00+02:00', '2027-03-28T06:00+02:00'],
            ],
            'until its last day, that day included' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::EveryDay, until: new Some('2027-02-02')),
                '2027-01-01T00:00Z',
                ['2027-02-01T09:00+01:00', '2027-02-02T09:00+01:00'],
            ],
            'nothing once its last day is over' => [
                '2027-02-01T09:00',
                new RepeatData(RepeatKind::Hours, until: new Some('2027-02-02')),
                '2027-03-01T00:00Z',
                [],
            ],
        ];
    }

    public function test_the_times_between_two_moments_hold_both_ends(): void
    {
        $timetable = self::timetable('2027-02-01T09:00', new RepeatData(RepeatKind::EveryDay));
        $first = CarbonImmutable::parse('2027-02-01T09:00+01:00');
        $last = CarbonImmutable::parse('2027-02-03T09:00+01:00');

        $this->assertSame(
            ['2027-02-01T09:00+01:00', '2027-02-02T09:00+01:00', '2027-02-03T09:00+01:00'],
            self::inAmsterdam($timetable->between($first, $last)),
        );
        $this->assertTrue($timetable->firstAfter($last)->get()->equalTo('2027-02-04T09:00+01:00'));
        $this->assertTrue(self::timetable('2027-02-01T09:00')->firstAfter($last)->isEmpty());
    }

    /**
     * The timetable of a time in Amsterdam.
     */
    private static function timetable(string $localTime, RepeatData $repeat = new RepeatData()): Timetable
    {
        return new Timetable(new TimeTriggerData($localTime, 'Europe/Amsterdam', $repeat));
    }

    /**
     * The times as the clock of Amsterdam shows them.
     *
     * @param  list<CarbonImmutable>  $times
     * @return list<string>
     */
    private static function inAmsterdam(array $times): array
    {
        return array_map(
            static fn (CarbonImmutable $time): string => $time->setTimezone('Europe/Amsterdam')->format('Y-m-d\TH:iP'),
            $times,
        );
    }
}
