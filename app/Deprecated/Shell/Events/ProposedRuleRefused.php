<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A project owner refused a proposal; its author is told the reason, and the proposal and its request stay readable.
 *
 * @deprecated
 */
final readonly class ProposedRuleRefused implements ShellEvent
{
    public ActorReference $author;

    public function __construct(
        public string $proposalId,
        ActorIdentity $author,
        public string $reason,
    ) {
        $this->author = ActorReference::of($author);
    }

    public static function forProposal(RuleProposal $proposal, string $reason): self
    {
        $author = ActorReference::fromStored($proposal->author_type, $proposal->author_id);

        return new self($proposal->id, $author, $reason);
    }
}
