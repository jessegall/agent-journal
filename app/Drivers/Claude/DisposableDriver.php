<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\DisposableAgents\PromptAnswer;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Options\Option;
use Override;

/**
 * Claude Code for one reply: no tools, no settings, no skills and no saved session.
 */
final readonly class DisposableDriver implements Contracts\DisposableDriver
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsFolder(): string
    {
        return '/etc/claude-code';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsFiles(DriverEffort $effort): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(DriverModel $model, DriverEffort $effort, string $instruction, string $schema): array
    {
        return [
            'claude',
            '--print',
            '--model',
            $model->key(),
            '--effort',
            $effort->key(),
            '--tools=',
            '--strict-mcp-config',
            '--setting-sources=',
            '--disable-slash-commands',
            '--system-prompt',
            $instruction,
            '--json-schema',
            $schema,
            '--output-format',
            'json',
            '--no-session-persistence',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outcomeOf(string $printed): PromptAnswer
    {
        $result = Option::fromValue(array_last(JsonLine::linesOf($printed)));
        $event = $result->map(StreamJsonEvent::of(...));
        $usedTokens = $event->flatMap(static fn (StreamJsonEvent $found): Option => $found->measuredTokens());

        if (JsonLine::isCutOff($printed)) {
            return PromptAnswer::failed(PromptFailure::CutOff, $usedTokens);
        }

        if ($event->filter(static fn (StreamJsonEvent $found): bool => $found->isSignInRefused())->isDefined()) {
            return PromptAnswer::failed(PromptFailure::SignInRefused, $usedTokens);
        }

        if ($event->filter(static fn (StreamJsonEvent $found): bool => $found->isSuccess())->isEmpty()) {
            return PromptAnswer::failed(PromptFailure::Failed, $usedTokens);
        }

        return PromptAnswer::answered($result->get()->values('structured_output'), $usedTokens);
    }
}
