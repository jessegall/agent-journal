<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\DisposableAgents\PromptOutcome;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Options\Option;
use Override;

/**
 * Codex for one reply: no shell, no other tools, no settings, no skills and no saved session.
 */
final readonly class DisposableDriver implements Contracts\DisposableDriver
{
    /**
     * The parts of Codex that would give it a tool or a text of their own.
     */
    private const array DISABLED = [
        'shell_tool',
        'shell_snapshot',
        'apps',
        'browser_use',
        'browser_use_external',
        'computer_use',
        'hooks',
        'plugins',
        'remote_plugin',
        'multi_agent',
        'image_generation',
        'view_image',
        'sleep_tool',
    ];

    /**
     * The texts Codex adds to a prompt by itself, each left out.
     */
    private const array SETTINGS = [
        'web_search="disabled"',
        'skills.include_instructions=false',
        'include_permissions_instructions=false',
        'include_environment_context=false',
        'include_apps_instructions=false',
        'project_doc_max_bytes=0',
        'approval_policy="never"',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsFolder(): string
    {
        return '/etc/codex';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(DriverModel $model, DriverEffort $effort, string $instruction, string $schema): array
    {
        $settings = [
            ...self::SETTINGS,
            'model_reasoning_effort="'.$effort->key().'"',
            'model_instructions_file="'.Mount::PROMPT_FOLDER.'/instruction.md"',
        ];

        return [
            'codex',
            'exec',
            '--model',
            $model->key(),
            '--sandbox',
            'read-only',
            '--ephemeral',
            '--ignore-user-config',
            '--skip-git-repo-check',
            ...self::repeated('--disable', self::DISABLED),
            ...self::repeated('-c', $settings),
            '--output-schema',
            Mount::PROMPT_FOLDER.'/schema.json',
            '--json',
            '-',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outcomeOf(string $printed): PromptOutcome
    {
        $events = array_map(static fn (JsonLine $line): ExecEvent => new ExecEvent($line), JsonLine::linesOf($printed));
        $messages = array_filter($events, static fn (ExecEvent $event): bool => $event->isAgentMessage());
        $end = Option::fromValue(array_last($events));
        $completed = $end->filter(static fn (ExecEvent $event): bool => $event->isTurnCompleted());
        $usedTokens = $end->flatMap(static fn (ExecEvent $event): Option => $event->measuredTokens());

        if (JsonLine::isCutOff($printed)) {
            return PromptOutcome::failed(PromptFailure::CutOff, $usedTokens);
        }

        if ($completed->isEmpty()) {
            return PromptOutcome::failed(PromptFailure::Failed, $usedTokens);
        }

        $values = Option::fromValue(array_last($messages))
            ->flatMap(static fn (ExecEvent $event): Option => $event->agentText())
            ->flatMap(self::valuesIn(...));

        return PromptOutcome::answered($values, $usedTokens);
    }

    /**
     * The values the message of the agent holds as JSON.
     *
     * @param  string  $message
     * @return Option<array<array-key, mixed>>
     */
    private static function valuesIn(string $message): Option
    {
        return Option::fromValue(array_last(JsonLine::linesOf($message)))
            ->flatMap(static fn (JsonLine $line): Option => $line->values());
    }

    /**
     * The flag before each of the values.
     *
     * @param  string  $flag
     * @param  list<string>  $values
     * @return list<string>
     */
    private static function repeated(string $flag, array $values): array
    {
        return array_merge(...array_map(static fn (string $value): array => [$flag, $value], $values));
    }
}
