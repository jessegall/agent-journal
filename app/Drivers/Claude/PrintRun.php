<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A Claude session held across `claude --print` calls: the journal names the session, the answer is what the
 * call prints, and its hooks report what it does on the way.
 */
final class PrintRun extends OneShotRun
{
    /**
     * How Claude prints that no model answered it, as one line in the place of an answer.
     */
    private const string REFUSED = '/^API Error: .*(?:429|529|Overloaded|Connection)[^\n]*$/';

    #[Override]
    protected function executable(): string
    {
        return ClaudeAccountProvider::KEY;
    }

    #[Override]
    protected function argumentsFor(): array
    {
        $others = ClaudeArgumentBuilder::fallbackOf($this->start);

        if ($this->sessionId->isEmpty()) {
            $this->sessionId = Some::create($this->start->newSessionId);

            return ['--print', ...$others, ...ClaudeArgumentBuilder::opening($this->start, $this->sessionId())];
        }

        return ['--print', ...$others, ...ClaudeArgumentBuilder::resumingUnwatched($this->start, $this->sessionId())];
    }

    #[Override]
    protected function readTurn(DriverConnection $connection): void
    {
        $lines = [...$this->linesOf($connection)];
        $response = implode("\n", $lines);

        // A call that ended without an answer reports no end of its turn.
        if (Option::fromValue($response)->isEmpty()) {
            return;
        }

        if (preg_match(self::REFUSED, $response) === 1) {
            // What it did before that is printed nowhere, so the turn goes on in its session and is not made anew.
            $this->patience()->work();
            $this->patience()->giveUp(ProviderTrouble::Overloaded);
        }

        $this->deliver(DriverOutputType::Text, new Some($response));
        $this->deliver(DriverOutputType::TurnCompleted, new Some($response));
    }
}
