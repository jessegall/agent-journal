<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordMakerReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Support\RecordOwnerPillReader;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Http\Requests\DocumentRequest;
use Domain\Documents\Models\Document;
use Illuminate\Support\Collection;
use Override;

/**
 * The summary, the status and the facts of the document the address names.
 *
 * @implements PageResolver<list<EditorDetailData>>
 */
final readonly class DocumentDetailsResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private DocumentRequest $request,
        private ActorNameReader $names,
        private RecordOwnerPillReader $pills,
        private RecordMakerReader $makers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Document::class, $this->request->recordId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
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
}
