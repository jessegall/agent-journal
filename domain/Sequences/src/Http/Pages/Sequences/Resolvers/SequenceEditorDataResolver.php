<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Sequences\Data\SequenceEditorSectionData;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Domain\Sequences\Models\Sequence;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * The editor the Sequences page opens: of a new sequence, from what the request asks it to hold, or of the named one's steps; none while no editor is open.
 *
 * @extends PageDataResolver<SequenceEditorSectionData|Optional>
 */
#[Scoped]
final class SequenceEditorDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly NamedSequenceDataResolver $named,
        private readonly NewSequenceRequest $request,
    ) {}

    protected function resolveValue(): SequenceEditorSectionData|Optional
    {
        if (! $this->request->isEditing()) {
            return Optional::create();
        }

        $sequence = $this->named->resolve();

        if ($sequence === null) {
            return $this->newEditor();
        }

        return $this->stepsEditor($sequence);
    }

    private function newEditor(): SequenceEditorSectionData
    {
        return SequenceEditorSectionData::from([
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

    private function stepsEditor(Sequence $sequence): SequenceEditorSectionData
    {
        $sequenceResource = $sequence->asResource();

        return SequenceEditorSectionData::from([
            'name' => $sequenceResource->name,
            'steps' => $sequence->stepList(),
            'saveAddress' => route('sequences.change-sequence', ['sequence' => $sequenceResource->id], false),
            'method' => 'PATCH',
            'cancelAddress' => route('sequences.sequence', ['sequence' => $sequenceResource->id], false),
            'version' => (string) $sequenceResource->version,
        ]);
    }
}
