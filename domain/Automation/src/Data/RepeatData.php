<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\IntegerValuesBetween;
use Domain\Automation\Enums\MissedTimes;
use Domain\Automation\Enums\RepeatKind;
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
     * A day as a form writes it.
     */
    private const string DAY_FORMAT = 'Y-m-d';

    /**
     * @param  RepeatKind  $kind
     * @param  int  $hours  how many hours lie between two times, for a repeat by hours
     * @param  list<int>  $days  the chosen days of the week, from 1 for Monday to 7 for Sunday
     * @param  MissedTimes  $missedTimes
     * @param  Option<string>  $until  the last day it may run on
     */
    public function __construct(
        public readonly RepeatKind $kind = RepeatKind::Once,
        #[Between(1, 168)]
        public readonly int $hours = 1,
        #[RequiredIf('kind', RepeatKind::ChosenDays)]
        #[IntegerValuesBetween(1, 7)]
        public readonly array $days = [],
        public readonly MissedTimes $missedTimes = MissedTimes::OnlyLast,
        #[Nullable, DateFormat(self::DAY_FORMAT)]
        public readonly Option $until = new None(),
    ) {}
}
