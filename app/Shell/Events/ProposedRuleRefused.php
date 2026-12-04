<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorIdentity;
use App\Bus\Results\DefersUntilCommit;
use App\Shell\Models\RuleProposal;

/**
 * A project owner refused a proposal; its author is told the reason, and the proposal and its request stay readable.
 */
final readonly class ProposedRuleRefused implements ShellEvent
{
    use DefersUntilCommit;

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
