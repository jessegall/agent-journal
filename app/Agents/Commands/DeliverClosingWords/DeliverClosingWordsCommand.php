<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverClosingWords;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Contracts\AgentStackCommand;
use App\Messages\Policies\MessagePolicy;
use App\States\Data\StackTarget;

/**
 * A stopping agent's closing words go to the tagged message or to its shared inbox with its parent.
 * The existing reply and the shared inbox are read without row locks.
 *
 * @extends AgentCommand<null>
 */
#[ReadsOneSnapshot]
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class DeliverClosingWordsCommand extends AgentCommand implements AgentStackCommand
{
    public function __construct(public StackTarget $stack, public string $closingWords) {}

    public function target(): StackTarget
    {
        return $this->stack;
    }
}
