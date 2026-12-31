<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\DriverStartOptions;

/**
 * Builds the arguments that every way of running Claude takes: its model, its effort, the journal's settings, and
 * the session it opens or resumes.
 */
final readonly class ClaudeArgumentBuilder
{
    /**
     * The agent image holds the journal's own MCP servers and settings as Claude's managed configuration, which Claude
     * refuses to combine with a strict MCP configuration of its own; the managed configuration loads with any source.
     */
    private const string SETTING_SOURCES = '--setting-sources';

    /**
     * Claude's own tools that change no file and run no command, for an agent whose folder is on another machine. A
     * picture given to it is still read with Read.
     */
    private const string TOOLS_WITHOUT_FOLDER = 'Read,Skill,TodoWrite,ToolSearch,WebFetch,WebSearch';

    /**
     * The option that leaves out Claude's own tools that open web pages, for an agent that is kept from the web.
     */
    public const string WITHOUT_WEB = '--disallowedTools=WebFetch,WebSearch';

    /**
     * The arguments of a run that opens the session of this id.
     *
     * @param  DriverStartOptions  $start
     * @param  string  $sessionId
     * @return list<string>
     */
    public static function opening(DriverStartOptions $start, string $sessionId): array
    {
        return [...self::optionsOf($start), '--session-id', $sessionId];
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
        return [...self::optionsOf($start), '--resume', $sessionId];
    }

    /**
     * The arguments of a run nobody watches that goes on with the session, also one another account started.
     *
     * @param  DriverStartOptions  $start
     * @param  string  $sessionId
     * @return list<string>
     */
    public static function resumingUnwatched(DriverStartOptions $start, string $sessionId): array
    {
        return [...self::resuming($start, $sessionId), '--allow-account-switch'];
    }

    /**
     * The models Claude itself goes on with for one turn when its own is overloaded, of which it takes the first three.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function fallbackOf(DriverStartOptions $start): array
    {
        if ($start->otherModels === []) {
            return [];
        }

        return ['--fallback-model', implode(',', $start->otherModels)];
    }

    /**
     * The model, the effort when the start names one, the tools it goes without, and the settings.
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

        $tools = $start->hasDriverTools ? [] : ['--tools='.self::TOOLS_WITHOUT_FOLDER];
        $web = $start->hasWebTools ? [] : [self::WITHOUT_WEB];

        return ['--model', $start->model->key(), ...$effort, ...$tools, ...$web, self::SETTING_SOURCES, $sources];
    }
}
