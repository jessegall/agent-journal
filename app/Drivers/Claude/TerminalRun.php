<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\InteractiveRun;
use PhpOption\Some;

/**
 * A Claude session in its own terminal: the journal names the session, and a later start resumes it.
 */
final class TerminalRun extends InteractiveRun
{
    protected function program(): string
    {
        return 'claude';
    }

    protected function argumentsFor(string $prompt): array
    {
        $options = [
            '--model',
            $this->start->model->key(),
            ...HookProtocol::effortArguments($this->start),
            ...HookProtocol::SETTINGS,
        ];

        if ($this->sessionId->isEmpty()) {
            $this->sessionId = Some::create($this->start->newSessionId);

            return [
                ...$options,
                '--session-id',
                $this->sessionId(),
                $prompt,
            ];
        }

        return [
            ...$options,
            '--resume',
            $this->sessionId(),
            $prompt,
        ];
    }
}
