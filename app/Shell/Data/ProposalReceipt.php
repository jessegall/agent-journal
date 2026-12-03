<?php

declare(strict_types=1);

namespace App\Shell\Data;

use App\Shell\Dtos\ProposedRule;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Models\RuleProposal;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a proposal command answers: the proposal and its current revision, its state, and the fields a draft still
 * needs before review.
 */
final class ProposalReceipt extends Data
{
    /**
     * @param  list<string>  $missingFields
     */
    private function __construct(
        #[Ulid]
        public readonly string $proposalId,
        public readonly int $revision,
        public readonly ProposalStatus $status,
        public readonly array $missingFields,
    ) {}

    /**
     * @return array{proposal_id: string, revision: int, state: string, missing_fields: list<string>}
     */
    public function toArray(): array
    {
        return [
            'proposal_id' => $this->proposalId,
            'revision' => $this->revision,
            'state' => $this->status->value,
            'missing_fields' => $this->missingFields,
        ];
    }

    public static function of(RuleProposal $proposal, ProposedRule $proposed): self
    {
        return new self($proposal->id, $proposal->current_revision, $proposal->status, $proposed->missingFields());
    }
}
