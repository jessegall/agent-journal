<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use PhpOption\Some;

/**
 * A Claude conversation held across `claude --print` calls: the journal names the session, the answer is what the
 * call prints, and its hooks report what it does on the way.
 */
final class HooksRun extends OneShotRun
{
    /**
     * The agent image holds the journal's hooks and settings as Claude's managed configuration.
     */
    private const array SETTINGS = [
        '--setting-sources',
        'project',
    ];

    protected function program(): string
    {
        return 'claude';
    }

    protected function argumentsFor(): array
    {
        $options = [
            '--print',
            '--model',
            $this->start->model,
            ...self::SETTINGS,
        ];

        if ($this->sessionId->isEmpty()) {
            $this->sessionId = Some::create($this->start->newSessionId);

            return [
                ...$options,
                '--session-id',
                $this->sessionId(),
            ];
        }

        return [
            ...$options,
            '--resume',
            $this->sessionId(),
        ];
    }

    /**
     * The whole printed answer is the turn's text; a call that printed nothing failed.
     */
    protected function readTurn(ProgramConnection $connection): void
    {
        $lines = [...self::linesOf($connection)];
        $answer = implode("\n", $lines);

        if ($answer === '') {
            $this->deliver(DriverOutputType::TurnFailed, '');

            return;
        }

        $this->deliver(DriverOutputType::Text, $answer);
        $this->deliver(DriverOutputType::TurnCompleted, $answer);
    }
}
