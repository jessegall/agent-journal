<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Enums\DockerResizeStep;
use App\Engine\Updates\Enums\UpdateBarStatus;
use Carbon\CarbonImmutable;

/**
 * A restart of Docker with another amount of memory, as scripts/lib/docker-memory.sh writes it.
 */
final class DockerResize extends JournalDto
{
    /**
     * How many minutes after it ended a restart still shows as done or failed.
     */
    private const int SHOWN_MINUTES = 10;

    /**
     * How long a restart may write nothing, as nothing is written while Docker itself starts.
     */
    private const int SILENT_MINUTES = 10;

    /**
     * @param  UpdateBarStatus  $state
     * @param  DockerResizeStep  $step
     * @param  int  $fromMegabytes
     * @param  int  $toMegabytes
     * @param  CarbonImmutable  $startedAt
     * @param  CarbonImmutable  $reportedAt
     */
    public function __construct(
        public readonly UpdateBarStatus $state,
        public readonly DockerResizeStep $step,
        public readonly int $fromMegabytes,
        public readonly int $toMegabytes,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $reportedAt,
    ) {}

    /**
     * The restart a user requested at the time, before the script on the machine took it.
     */
    public static function requested(int $fromMegabytes, int $toMegabytes, CarbonImmutable $at): self
    {
        return new self(UpdateBarStatus::Working, DockerResizeStep::Agents, $fromMegabytes, $toMegabytes, $at, $at);
    }

    /**
     * The restart in the file, one name=value line each; none for a file that is not whole.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function ofFile(string $text): Option
    {
        $values = parse_ini_string($text, scanner_mode: INI_SCANNER_RAW) ?: [];

        if (! isset($values['state'], $values['from'], $values['to'], $values['started'], $values['beat'])) {
            return new None();
        }

        $state = match ($values['state']) {
            'applied' => UpdateBarStatus::Done,
            'failed' => UpdateBarStatus::Failed,
            default => UpdateBarStatus::Working,
        };

        return new Some(new self(
            $state,
            DockerResizeStep::tryFrom($values['step'] ?? '') ?? DockerResizeStep::Journal,
            (int) $values['from'],
            (int) $values['to'],
            CarbonImmutable::createFromTimestamp((int) $values['started']),
            CarbonImmutable::createFromTimestamp((int) $values['beat']),
        ));
    }

    /**
     * Whether it runs now or ended a moment ago.
     */
    public function isShownAt(CarbonImmutable $now): bool
    {
        $minutes = $this->isRunning() ? self::SILENT_MINUTES : self::SHOWN_MINUTES;

        return $this->reportedAt->isAfter($now->subMinutes($minutes));
    }

    /**
     * Whether it did not end yet.
     */
    public function isRunning(): bool
    {
        return $this->state->is(UpdateBarStatus::Working);
    }

    /**
     * Whether it can still be cancelled: until the agents are done and Docker stops.
     */
    public function canCancel(): bool
    {
        return $this->isRunning() && $this->step->is(DockerResizeStep::Agents);
    }
}
