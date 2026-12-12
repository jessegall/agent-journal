<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use Override;
use PhpOption\Some;

/**
 * A Claude session held across `claude --print` calls: the journal names the session, the answer is what the
 * call prints, and its hooks report what it does on the way.
 */
final class PrintRun extends OneShotRun
{
    #[Override]
    protected function program(): string
    {
        return ClaudeAccountProvider::KEY;
    }

    #[Override]
    protected function argumentsFor(): array
    {
        if ($this->sessionId->isEmpty()) {
            $this->sessionId = Some::create($this->start->newSessionId);

            return [
                '--print',
                ...ClaudeProgram::opening($this->start, $this->sessionId()),
            ];
        }

        return [
            '--print',
            ...ClaudeProgram::resuming($this->start, $this->sessionId()),
        ];
    }

    /**
     * The whole printed answer is the turn's text; a call that printed nothing failed.
     */
    #[Override]
    protected function readTurn(ProgramConnection $connection): void
    {
        $lines = [...self::linesOf($connection)];
        $response = implode("\n", $lines);

        if ($response === '') {
            $this->deliver(DriverOutputType::TurnFailed, '');

            return;
        }

        $this->deliver(DriverOutputType::Text, $response);
        $this->deliver(DriverOutputType::TurnCompleted, $response);
    }
}
