<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\RecordMakerReader;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Support\RecordOwnerPillReader;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Http\Requests\DocumentRequest;
use Domain\Documents\Models\Document;
use Illuminate\Support\Collection;
use Override;

/**
 * The summary, the status and the facts of the document the address names.
 *
 * @implements PageReader<list<EditorDetailData>>
 */
final readonly class DocumentDetailsReader implements PageReader
{
    public function __construct(
        private DocumentRequest $request,
        private ActorNameReader $names,
        private RecordOwnerPillReader $pills,
        private RecordMakerReader $makers,
    ) {}

    /**
     * Gives the record that receives the page signals.
     */
    private function place(): RecordReference
    {
        return RecordReference::to(Document::class, $this->request->recordId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): array
    {
        $document = $this->request->record();

        $statuses = new Collection(DocumentStatus::cases())
            ->mapWithKeys(static fn (DocumentStatus $status): array => [$status->value => $status->label()])
            ->all();

        $reference = RecordReference::of($document);
        $pills = $this->pills->pillsOf($reference, $this->pills->groupOf($reference));
        $pillDetails = array_values(EditorDetailData::collect($pills));
        $maker = $this->names->nameOrGone($this->makers->makerIdOf($reference, $document->actor_id));

        return [
            EditorDetailData::text(
                'abstract',
                __('documents.editor.summary'),
                $document->abstract->getOrElse(Document::EMPTY_TEXT),
                __('documents.editor.summary_placeholder'),
            ),
            EditorDetailData::choice('status', __('documents.editor.status'), $document->status->value, $statuses),
            ...$pillDetails,
            EditorDetailData::fact('number', __('core.editor.number'), (string) $document->number),
            EditorDetailData::fact('author', __('core.editor.made_by'), $maker),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $place = $this->place();
        $signals = [];

        $signals[] = ['broadcastName' => DataResolver::broadcastNameAt(DocumentEvent::class, $place)];
        $signals[] = ['broadcastName' => DataResolver::broadcastNameAt(RecordShareEvent::class, $place)];

        return $signals;
    }
}
