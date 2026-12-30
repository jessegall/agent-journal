<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Enums\StoppedServiceOutcome;

/**
 * One service that stopped on its own as the updater last reported it: what became of it, why it stopped and since when.
 */
final class StoppedService extends JournalDto
{
    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 5;

    /**
     * The reason of a service that ran out of memory.
     */
    private const string OUT_OF_MEMORY = 'memory';

    /**
     * The reason of a service whose pod waits for room on a disk.
     */
    private const string DISK_FULL = 'disk';

    /**
     * @param  string  $service
     * @param  StoppedServiceOutcome  $outcome
     * @param  string  $cause
     * @param  int  $exitCode
     * @param  int  $since  the seconds since 1970 at which it was first seen stopped
     */
    public function __construct(
        public readonly string $service,
        public readonly StoppedServiceOutcome $outcome,
        public readonly string $cause,
        public readonly int $exitCode,
        public readonly int $since,
    ) {}

    /**
     * The service one tab-separated line of the report holds; none for a line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT) {
            return None::create();
        }

        [$service, $outcome, $cause, $exitCode, $since] = $fields;

        return Option::fromValue(StoppedServiceOutcome::tryFrom($outcome))->map(
            static fn (StoppedServiceOutcome $found): self => new self(
                $service,
                $found,
                $cause,
                (int) $exitCode,
                (int) $since,
            ),
        );
    }

    /**
     * Why it stopped, in words: memory, a full disk, or the code it ended with.
     */
    public function reason(): string
    {
        if ($this->cause === self::OUT_OF_MEMORY) {
            return __('core.engine.health.cause.out_of_memory');
        }

        if ($this->cause === self::DISK_FULL) {
            return __('core.engine.health.cause.disk_full');
        }

        return __('core.engine.health.cause.exit_code', ['code' => $this->exitCode]);
    }

    /**
     * Whether it still stands still.
     */
    public function isDown(): bool
    {
        return ! $this->outcome->is(StoppedServiceOutcome::Back);
    }
}
