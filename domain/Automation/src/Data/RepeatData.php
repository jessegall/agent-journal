<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\IntegerValuesBetween;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\RepeatType;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;

/**
 * How a time comes back, until when, and what happens with the times that were missed.
 */
final class RepeatData extends JournalData
{
    /**
     * The most hours between two times: a week.
     */
    public const int HOURS_LIMIT = 168;

    /**
     * The fewest minutes between two times of a repeat by minutes.
     */
    public const int MINUTES_MINIMUM = 5;

    /**
     * The most minutes between two times of a repeat by minutes; a longer span is a repeat by hours.
     */
    public const int MINUTES_LIMIT = 59;

    /**
     * A day as a form writes it.
     */
    private const string DAY_FORMAT = 'Y-m-d';

    /**
     * @param  RepeatType  $type
     * @param  int  $hours  how many hours lie between two times, for a repeat by hours
     * @param  int  $minutes  how many minutes lie between two times, for a repeat by minutes
     * @param  list<int>  $days  the chosen days of the week, from 1 for Monday to 7 for Sunday
     * @param  CatchUp  $missedTimes
     * @param  Option<string>  $until  the last day it may run on
     */
    public function __construct(
        public readonly RepeatType $type = RepeatType::Once,
        #[Between(1, self::HOURS_LIMIT)]
        public readonly int $hours = 1,
        #[Between(self::MINUTES_MINIMUM, self::MINUTES_LIMIT)]
        public readonly int $minutes = 15,
        #[RequiredIf('type', RepeatType::ChosenDays), IntegerValuesBetween(1, 7)]
        public readonly array $days = [],
        public readonly CatchUp $missedTimes = CatchUp::OnlyLast,
        #[Nullable, DateFormat(self::DAY_FORMAT)]
        public readonly Option $until = new None(),
    ) {}

    /**
     * The seconds between two times of a repeat by hours or minutes.
     */
    public function secondsBetween(): int
    {
        if ($this->type->is(RepeatType::Minutes)) {
            return $this->minutes * 60;
        }

        return $this->hours * 3600;
    }
}
