<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\InteractiveRun;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A Codex session in its own terminal: the thread is Codex's own, learnt from the driver's first hook call, and
 * a later start resumes it.
 */
final class TerminalRun extends InteractiveRun
{
    /**
     * No approval or sandbox in the agent's own container.
     */
    private const array OPTIONS = ['--dangerously-bypass-approvals-and-sandbox'];

    #[Override]
    protected function executable(): string
    {
        return CodexAccountProvider::KEY;
    }

    #[Override]
    protected function argumentsFor(string $prompt): array
    {
        $options = [
            '--model',
            $this->start->model->key(),
            ...self::OPTIONS,
        ];

        if ($this->sessionId->isEmpty()) {
            return [...RunSettings::PROFILE_ARGUMENTS, ...$options, $prompt];
        }

        return [...RunSettings::PROFILE_ARGUMENTS, 'resume', ...$options, $this->sessionId(), $prompt];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function settings(): Option
    {
        return new Some(RunSettings::ofStart($this->start)->toToml());
    }
}
