<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use App\Actors\Contracts\ActorVisibility;
use App\Navigation\Contracts\DraftProducers;
use Domain\Sequences\Data\SequenceEditorPartData;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Domain\Sequences\Models\Sequence;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Sequences page: the newest sequences, and beside them the one chosen, or the editor of a new sequence or of the
 * chosen one's steps. A sequence that is not there is not found.
 */
#[TypeScript]
final class SequencesPage extends Data
{
    private const int LIST_LIMIT = 200;

    /**
     * @var list<SequenceRow>
     */
    #[DataCollectionOf(SequenceRow::class)]
    public readonly Lazy|array $sequences;

    public readonly Lazy|SequenceDetail|null $chosen;

    public readonly Lazy|SequenceEditorPartData|null $editor;

    /**
     * Whether an agent can draft a new sequence after asking a few questions.
     */
    public readonly bool $canDraft;

    /**
     * Whether the caller may read every owner's runs, so the Runs view is offered.
     */
    public readonly bool $canReadRuns;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(ActorVisibility::class)]
        public readonly ActorVisibility $visibility,
        #[Hidden, FromContainer(NewSequenceRequest::class)]
        public readonly NewSequenceRequest $request,

        // ----------[ Input ]----------

        public readonly string|null $sequenceId = null,
        #[Hidden]
        public readonly bool $isEditing = false,
    ) {
        $this->canDraft = $this->producers->offersGuided('sequence');
        $this->canReadRuns = $this->visibility->canReadAcrossOwners();
        $this->sequences = Lazy::closure(fn () => $this->resolveSequences());
        $this->chosen = Lazy::closure(fn () => $this->resolveChosen());
        $this->editor = Lazy::closure(fn () => $this->resolveEditor());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<SequenceRow>
     */
    private function resolveSequences(): array
    {
        $sequences = Sequence::query()->newestCreatedFirst()->limit(self::LIST_LIMIT)->get()->all();

        return array_map(SequenceRow::fromSequence(...), array_values($sequences));
    }

    private function resolveChosen(): SequenceDetail|null
    {
        if ($this->sequenceId === null || $this->isEditing) {
            return null;
        }

        return SequenceDetail::fromSequence($this->sequenceCalled($this->sequenceId));
    }

    private function resolveEditor(): SequenceEditorPartData|null
    {
        if (! $this->isEditing) {
            return null;
        }

        if ($this->sequenceId === null) {
            return $this->newEditor();
        }

        return $this->stepsEditor($this->sequenceCalled($this->sequenceId));
    }

    private function newEditor(): SequenceEditorPartData
    {
        return SequenceEditorPartData::from([
            'name' => $this->request->name(),
            'steps' => array_map(fn (string $title) => SequenceStepData::from([
                'id' => strtolower((string) Str::ulid()),
                'title' => $title,
                'runsWhen' => 'The step before it is done',
                'doneWhen' => $this->request->doneWhen(),
            ]), $this->request->stepTitles()),
            'saveAddress' => route('sequences.define-sequence', [], false),
            'method' => 'POST',
            'cancelAddress' => route('sequences.index', [], false),
            'draftedBy' => $this->request->draftedBy(),
        ]);
    }

    private function stepsEditor(Sequence $sequence): SequenceEditorPartData
    {
        return SequenceEditorPartData::from([
            'name' => $sequence->name,
            'steps' => $sequence->stepList(),
            'saveAddress' => route('sequences.change-sequence', ['sequence' => $sequence->id], false),
            'method' => 'PATCH',
            'cancelAddress' => route('sequences.sequence', ['sequence' => $sequence->id], false),
            'version' => (string) $sequence->version,
        ]);
    }

    private function sequenceCalled(string $id): Sequence
    {
        try {
            return Sequence::findById($id);
        } catch (SequenceMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }
}
