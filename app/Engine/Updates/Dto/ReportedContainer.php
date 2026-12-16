<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;

/**
 * One container of the installation as the updater last reported it: its name, service, number, state, health, start
 * and restarts.
 */
final class ReportedContainer extends JournalDto
{
    /**
     * The state Docker gives a container that runs.
     */
    private const string RUNNING = 'running';

    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 7;

    public function __construct(
        public readonly string $name,
        public readonly string $service,
        public readonly int $number,
        public readonly string $state,
        public readonly string $health,
        public readonly string $startedAt,
        public readonly int $restarts,
    ) {}

    /**
     * The container one tab-separated line of the report holds.
     */
    public static function ofLine(string $line): self
    {
        $given = explode("\t", $line);
        $fields = array_pad($given, self::FIELD_COUNT, '');
        $name = ltrim($fields[0], '/');

        return new self(
            $name,
            $fields[1],
            (int) $fields[2],
            $fields[3],
            $fields[4],
            $fields[5],
            (int) $fields[6],
        );
    }

    /**
     * Whether the container runs.
     */
    public function isRunning(): bool
    {
        return $this->state === self::RUNNING;
    }
}
