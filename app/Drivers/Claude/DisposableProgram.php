<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
use Override;

/**
 * Claude Code for one reply: no tools, no settings, no skills and no saved session.
 */
final readonly class DisposableProgram implements Contracts\DisposableProgram
{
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
    public function replyIn(string $printed): Option
    {
        return Option::fromValue(array_last(JsonLine::linesOf($printed)))
            ->flatMap(static fn (JsonLine $line): Option => $line->values('structured_output'));
    }
}
