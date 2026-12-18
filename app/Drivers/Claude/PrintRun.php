<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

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

    #[Override]
    protected function readTurn(ProgramConnection $connection): void
    {
        $lines = [...self::linesOf($connection)];
        $response = implode("\n", $lines);

        if (Option::fromValue($response)->isEmpty()) {
            $this->deliver(DriverOutputType::TurnFailed);

            return;
        }

        $this->deliver(DriverOutputType::Text, new Some($response));
        $this->deliver(DriverOutputType::TurnCompleted, new Some($response));
    }
}
