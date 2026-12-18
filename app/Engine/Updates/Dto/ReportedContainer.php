<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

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

    /**
     * @param  string  $name
     * @param  string  $service
     * @param  int  $number
     * @param  string  $state
     * @param  string  $startedAt
     * @param  int  $restarts
     * @param  Option<string>  $health  none for a container without a health check
     */
    public function __construct(
        public readonly string $name,
        public readonly string $service,
        public readonly int $number,
        public readonly string $state,
        public readonly string $startedAt,
        public readonly int $restarts,
        public readonly Option $health = new None(),
    ) {}

    /**
     * The container one tab-separated line of the report holds; none for a line that lacks a field.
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

        $name = ltrim($fields[0], '/');
        $number = (int) $fields[2];
        $restarts = (int) $fields[6];
        $health = Option::fromText($fields[4]);

        $container = new self(
            $name,
            $fields[1],
            $number,
            $fields[3],
            $fields[5],
            $restarts,
            $health,
        );

        return new Some($container);
    }

    /**
     * Whether the container runs.
     */
    public function isRunning(): bool
    {
        return $this->state === self::RUNNING;
    }
}
