<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Data\Pages\DeclarationData;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Shell\Data\ShellClassSet;

/**
 * One proposal answering the request: its state, author and every revision, newest first.
 *
 * @deprecated
 */
#[TypeScript]
final class ProposalData extends Data
{
    /**
     * @param  list<DeclarationData>  $revisions
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $state,
        public readonly int $currentRevision,
        public readonly string $author,
        #[DataCollectionOf(DeclarationData::class)]
        public readonly array $revisions,
    ) {}

    /**
     * The proposal with its newest revisions, each declared with the classes of the rule active now.
     *
     * @param  Collection<int, RuleProposalRevision>  $revisions
     */
    public static function ofProposal(RuleProposal $proposal, ShellClassSet $classes, Collection $revisions): self
    {
        $proposalResource = $proposal->asResource();

        $declarations = $revisions->map(
            fn (RuleProposalRevision $revision) => DeclarationData::fromRevision($revision, $classes),
        );

        return self::from([
            'id' => $proposalResource->id,
            'state' => $proposalResource->status->value,
            'currentRevision' => $proposalResource->currentRevision,
            'author' => "{$proposalResource->authorType}:{$proposalResource->authorId}",
            'revisions' => array_values($declarations->all()),
        ]);
    }
}
