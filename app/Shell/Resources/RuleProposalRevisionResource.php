<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Resources\ReaderProofResource;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleRevision;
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
