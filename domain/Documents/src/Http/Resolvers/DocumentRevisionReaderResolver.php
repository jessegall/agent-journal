<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Documents\Http\Requests\DocumentRevisionRequest;
use Override;

/**
 * Reads one revision of a document as it was saved, with who saved it and when, and the way back to its current text.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class DocumentRevisionReaderResolver implements PageResolver
{
    public function __construct(
        private DocumentRevisionRequest $request,
        private ActorNameReader $names,
    ) {}

    /**
     * The revision's title, abstract and text under its number, the person who saved it and when, the current text and
     * the document's history.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $document = $this->request->record();
        $revision = $this->request->revision();

        $meta = __('documents.revision.reader.meta', [
            'document' => $document->number,
            'revision' => $revision->number,
        ]);

        $savedAt = $revision->created_at->isoFormat(__('documents.revision.to_reader_line.time_format'));
        $currentHref = route('documents.show', $document->id);
        $current = ReaderLineData::linkingTo($document->title, __('documents.revision.reader.current_line'), $currentHref);
        $history = $document->allNewestRevisions()->map->toReaderLine()->values()->all();

        return RecordReaderData::titled($revision->title)
            ->withIcon(Icon::Documents)
            ->withMeta($meta)
            ->withSubtitleWhenSet($revision->abstract)
            ->withField(__('documents.revision.reader.saved_by'), $this->names->nameOf($revision->actor_id))
            ->withField(__('documents.revision.reader.saved_at'), $savedAt)
            ->withMarkdownBodyWhenSet($revision->body)
            ->withOutline(__('documents.reader_outline'))
            ->withSection(__('documents.revision.reader.current'), [$current])
            ->withFactSection(__('documents.reader_history'), $history);
    }
}
