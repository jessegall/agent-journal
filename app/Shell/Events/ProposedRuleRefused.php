<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Models\RuleProposal;

/**
 * A project owner refused a proposal; its author is told the reason, and the proposal and its request stay readable.
 */
final readonly class ProposedRuleRefused implements ShellEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $proposalId,
        public string $authorType,
        public string $authorId,
        public string $reason,
    ) {}

    public static function forProposal(RuleProposal $proposal, string $reason): self
    {
        return new self($proposal->id, $proposal->author_type, $proposal->author_id, $reason);
    }
}
