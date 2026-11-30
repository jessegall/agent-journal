<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Codex;

use App\Agents\Drivers\Enums\CodexAgentFeature;
use App\Agents\Drivers\StartConditions\JournalServerStart;
use App\Agents\Drivers\StartConditions\OutsideContainer;
use App\Agents\Drivers\StartConditions\ResumedStart;
use App\Agents\Drivers\StartConditions\TurnStart;
use App\Agents\Exceptions\ProfileRefused;
use App\Processes\AnyContext;
use App\Processes\Argument;
use App\Processes\ArgumentBuilder;
use App\Values\DriverStart;

/**
 * The command line of Codex: a headless turn runs `codex exec --json` and a later turn resumes the thread the first
 * one started, a terminal resumes only the conversation Codex acknowledged; both with the one flag that skips every
 * approval and sandbox, the model and effort, every agent feature off.
 *
 * @extends ArgumentBuilder<DriverStart>
 */
final readonly class CodexArguments extends ArgumentBuilder
{
    public const string EXECUTABLE = 'codex';

    private const int JOURNAL_STARTUP_SECONDS = 30;

    private const int JOURNAL_TOOL_SECONDS = 600;

    /**
     * The start's grant, which Codex hands its MCP server only by name, as the image's config names it.
     */
    private const array JOURNAL_GRANT_VARIABLES = [
        'JOURNAL_URL',
        'JOURNAL_START_TOKEN',
        'JOURNAL_PROFILE',
        'JOURNAL_PROFILE_REVISION',
    ];

    protected function arguments(): array
    {
        return [
            Argument::for(new AnyContext(), self::EXECUTABLE),
            Argument::for(new TurnStart(), 'exec'),
            Argument::for(new ResumedStart(), fn (DriverStart $start) => [
                'resume',
                $start->sessionId,
            ]),
            Argument::for(new TurnStart(), ['--json', '--skip-git-repo-check']),
            // The journal's hook decides each call, and the container is the only boundary.
            Argument::for(new AnyContext(), '--dangerously-bypass-approvals-and-sandbox'),
            Argument::option(['-m', '{value}'], fn (DriverStart $start) => $start->model),
            Argument::option(['-c', 'model_reasoning_effort={value}'], fn (DriverStart $start) => $start->effort),
            Argument::for(new AnyContext(), $this->featuresOff()),
            // A contained start reads the journal's server from its image's config, with the hook arguments it needs.
            Argument::for(new OutsideContainer(new JournalServerStart()), $this->journalServer(...)),
            Argument::option(['{value}'], fn (DriverStart $start) => $start->prompt),
        ];
    }

    /**
     * The journal's MCP server for the start, as Claude Code's mcp.json names it: its command, its arguments and the
     * waits of the image's own configuration.
     *
     * @return list<string>
     *
     * @throws ProfileRefused
     */
    private function journalServer(DriverStart $start): array
    {
        $server = ($start->journalServer ?? throw ProfileRefused::unresolvedSetting('no journal MCP server'))
            ->resolved();

        $settings = [
            'command' => self::toml($server->command),
            'args' => self::toml($server->arguments()),
            'env_vars' => self::toml(self::JOURNAL_GRANT_VARIABLES),
            'startup_timeout_sec' => self::JOURNAL_STARTUP_SECONDS,
            'tool_timeout_sec' => self::JOURNAL_TOOL_SECONDS,
        ];

        return array_merge(...array_map(
            fn (string $key, string|int $value) => [
                '-c',
                "mcp_servers.journal.{$key}={$value}",
            ],
            array_keys($settings),
            $settings,
        ));
    }

    /**
     * @param  string|list<string>  $value
     */
    private static function toml(string|array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return list<string>
     */
    private function featuresOff(): array
    {
        return array_merge(...array_map(
            fn (CodexAgentFeature $feature) => [
                '-c',
                "features.{$feature->value}=false",
            ],
            CodexAgentFeature::cases(),
        ));
    }
}
