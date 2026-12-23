<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * One time on the clock of a time zone, as its maker chose it.
 */
final class TimeTriggerData extends JournalData
{
    /**
     * A time as a form writes it, without its zone.
     */
    private const string LOCAL_FORMAT = 'Y-m-d\TH:i';

    public function __construct(
        #[DateFormat(self::LOCAL_FORMAT)]
        public readonly string $localTime,
        #[Rule('timezone:all_with_bc')]
        public readonly string $timezone,
    ) {}

    /**
     * The moment as the clock of the zone shows it.
     */
    public static function at(CarbonImmutable $moment, string $timezone): self
    {
        $localTime = $moment->setTimezone($timezone)->format(self::LOCAL_FORMAT);

        return new self($localTime, $timezone);
    }

    /**
     * The moment the time stands for.
     */
    public function moment(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->localTime, $this->timezone)->utc();
    }

    /**
     * Whether the clock of the zone ever shows the time: it skips an hour when summer time starts.
     */
    public function isOnClock(): bool
    {
        return self::at($this->moment(), $this->timezone)->localTime === $this->localTime;
    }
}
