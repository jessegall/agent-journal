<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\Bus\Contracts\AgentStackCommand;
use App\Messages\Policies\MessagePolicy;
use App\States\Data\StackTarget;

/**
 * An agent asks to stop with these closing words: a subagent sends them into the inbox it shares with its parent, so
 * its answer reaches the parent even when it sent no message itself.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class ShareClosingWordsCommand extends Command implements AgentStackCommand
{
    public function __construct(public StackTarget $stack, public string $closingWords) {}

    public function target(): StackTarget
    {
        return $this->stack;
    }
}
