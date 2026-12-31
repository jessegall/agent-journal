<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\InteractiveRun;
use App\Engine\Options\Some;
use Override;

/**
 * A Claude session in its own terminal: the journal names the session, and a later start resumes it.
 */
final class TerminalRun extends InteractiveRun
{
    #[Override]
    protected function executable(): string
    {
        return ClaudeAccountProvider::KEY;
    }

    #[Override]
    protected function argumentsFor(string $prompt): array
    {
        $others = ClaudeArgumentBuilder::fallbackOf($this->start);

        if ($this->sessionId->isEmpty()) {
            $this->sessionId = Some::create($this->start->newSessionId);

            return [...$others, ...ClaudeArgumentBuilder::opening($this->start, $this->sessionId()), $prompt];
        }

        return [...$others, ...ClaudeArgumentBuilder::resuming($this->start, $this->sessionId()), $prompt];
    }
}
