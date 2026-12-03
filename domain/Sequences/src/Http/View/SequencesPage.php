<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Sequences\Data\SequenceEditorPartData;
use Domain\Sequences\Resolvers\ChosenSequenceResolver;
use Domain\Sequences\Resolvers\NewestSequencesResolver;
use Domain\Sequences\Resolvers\RunListOfferResolver;
use Domain\Sequences\Resolvers\SequenceDraftOfferResolver;
use Domain\Sequences\Resolvers\SequenceEditorResolver;
use Domain\Sequences\Resolvers\SequenceIdResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Sequences page: the newest sequences, and beside them the one chosen, or the editor of a new sequence or of the
 * chosen one's steps. A sequence that is not there is not found.
 */
#[TypeScript]
final class SequencesPage extends Data
{
    /**
     * @param  list<SequenceRow>  $sequences
     */
    public function __construct(
        #[DataCollectionOf(SequenceRow::class), Resolver(NewestSequencesResolver::class)]
        public readonly array $sequences,
        #[Resolver(ChosenSequenceResolver::class)]
        public readonly SequenceDetail|null $chosen,
        #[Resolver(SequenceEditorResolver::class)]
        public readonly SequenceEditorPartData|null $editor,
        // Whether an agent can draft a new sequence after asking a few questions.
        #[Resolver(SequenceDraftOfferResolver::class)]
        public readonly bool $canDraft,
        // Whether the caller may read every owner's runs, so the Runs view is offered.
        #[Resolver(RunListOfferResolver::class)]
        public readonly bool $canReadRuns,
        #[Ulid]
        #[Resolver(SequenceIdResolver::class)]
        public readonly string|null $sequenceId,
    ) {}
}
