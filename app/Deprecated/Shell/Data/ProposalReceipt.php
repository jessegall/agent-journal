<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Models\RuleProposal;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a proposal command answers: the proposal and its current revision, its state, and the fields a draft still
 * needs before review.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProposalReceipt extends Data
{
    /**
     * @param  list<string>  $missingFields
     */
    private function __construct(
        #[Ulid]
        public readonly string $proposalId,
        public readonly int $revision,
        #[MapName('state')]
        public readonly ProposalStatus $status,
        public readonly array $missingFields,
    ) {}

    public static function of(RuleProposal $proposal, ProposedRule $proposed): self
    {
        $proposalResource = $proposal->asResource();

        return new self(
            $proposalResource->id,
            $proposalResource->currentRevision,
            $proposalResource->status,
            $proposed->missingFields(),
        );
    }
}
