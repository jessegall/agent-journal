<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\DriverStartOptions;

/**
 * The claude program with the arguments every way of running it takes: its model, its effort, the journal's settings, and
 * the session it opens or resumes.
 */
final readonly class ClaudeProgram
{
    /**
     * The agent image holds the journal's own MCP servers and settings as Claude's managed configuration, which Claude
     * refuses to combine with a strict MCP configuration of its own; the managed configuration loads with any source.
     */
    private const string SETTING_SOURCES = '--setting-sources';

    /**
     * The arguments of a run that opens the session of this id.
     *
     * @param  DriverStartOptions  $start
     * @param  string  $sessionId
     * @return list<string>
     */
    public static function opening(DriverStartOptions $start, string $sessionId): array
    {
        return [
            ...self::optionsOf($start),
            '--session-id',
            $sessionId,
        ];
    }

    /**
     * The arguments of a run that goes on with the session of this id.
     *
     * @param  DriverStartOptions  $start
     * @param  string  $sessionId
     * @return list<string>
     */
    public static function resuming(DriverStartOptions $start, string $sessionId): array
    {
        return [
            ...self::optionsOf($start),
            '--resume',
            $sessionId,
        ];
    }

    /**
     * The model, the effort when the start names one, and the settings.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    private static function optionsOf(DriverStartOptions $start): array
    {
        $effort = $start->effort->map(static fn (DriverEffort $effort): array => [
            '--effort',
            $effort->key(),
        ])->getOrElse([]);

        $sources = $start->instructionsFolder->isDefined() ? 'user' : 'project';

        return [
            '--model',
            $start->model->key(),
            ...$effort,
            self::SETTING_SOURCES,
            $sources,
        ];
    }
}
