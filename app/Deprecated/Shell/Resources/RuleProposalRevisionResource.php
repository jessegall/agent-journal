<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Resources\ReaderProofResource;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleRevision;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule proposal revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RuleProposalRevisionResource extends Resource
{
    use IncludesAuthorFields;

    /**
     * @param  RelatedResource<RuleProposalResource>  $proposal
     * @param  Collection<int, ReaderProofResource>  $readerProofs
     * @param  RelatedResource<RuleRevisionResource>  $ruleRevision
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $ruleProposalId,
        public readonly int $revision,
        public readonly string $evidence,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(RuleProposal::class)]
        public readonly RelatedResource $proposal = new RelatedResource(),
        #[DataCollectionOf(ReaderProofResource::class)]
        public readonly Collection $readerProofs = new Collection(),
        #[RelatedResourceOf(RuleRevision::class)]
        public readonly RelatedResource $ruleRevision = new RelatedResource(),
    ) {}
}
