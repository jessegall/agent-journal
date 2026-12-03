<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Bus\Contracts\AgentStackCommand;
use App\Messages\Policies\MessagePolicy;
use App\States\Data\StackTarget;

/**
 * An agent asks to stop with these closing words. Words that open with [reply:INBOX_ID:MESSAGE_NUMBER] are its reply to
 * that message, unless it already replied through the tool; untagged, a subagent's go into the inbox it shares with
 * its parent and a root agent's go nowhere.
 *
 * The reply check and the search for an inbox shared with the parent read unlocked rows.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class ShareClosingWordsCommand extends Command implements AgentStackCommand
{
    public function __construct(public StackTarget $stack, public string $closingWords) {}

    public function target(): StackTarget
    {
        return $this->stack;
    }
}
