<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Comments\Attributes\CommentableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Comments\Data\RecordCommentsData;
use Domain\Comments\Data\TextCommentsData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Support\CommentAudienceReader;
use Domain\Comments\Support\CommentPanelBuilder;
use Override;

/**
 * Adds the comments on a record to its reader, as a section below its first text. A record whose text can be commented on
 * gets them over that text instead, and one whose model takes none shows only those an agent wrote on it.
 */
final readonly class CommentsReaderExtension implements ReaderExtension
{
    public function __construct(
        private RecordTypeRegistry $recordTypes,
        private CommentPanelBuilder $panels,
        private CommentAudienceReader $audience,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! CommentableRecord::allows($record)) {
            return $reader;
        }

        $taken = $this->commentsOf($record);
        $comments = $taken->getOrElse(new TakesComments());

        if ($comments->isOnText) {
            return $reader->withTextPart(TextCommentsData::ofPanel($this->panels->panelOf($record)));
        }

        $panel = $this->panels->fullPanelOf($record);
        $isLeftOut = $taken->isEmpty() && $panel->comments === [];

        if ($isLeftOut) {
            return $reader;
        }

        return $reader->withSectionPart(RecordCommentsData::ofPanel($panel, $this->readerNoteOf($record, $comments)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if (CommentableRecord::allows($record)) {
            return [CommentEvent::class];
        }

        return [];
    }

    /**
     * Which agent reads what is written on the record, or who does while none works on it.
     */
    private function readerNoteOf(RecordReference $record, TakesComments $comments): string
    {
        $agentId = Option::fromValue($this->audience->agentsOn($record)[0] ?? null);

        return $agentId
            ->map(fn (string $id): string => __($comments->readerNote, ['name' => $this->names->nameOf($id)]))
            ->getOrCall(static fn (): string => __($comments->openNote));
    }

    /**
     * What the record's model says about its comments; none for a model that takes none.
     *
     * @param  RecordReference  $record
     * @return Option<TakesComments>
     */
    private function commentsOf(RecordReference $record): Option
    {
        return $this->recordTypes->findClassOf($record->type)->flatMap(
            static fn (string $model): Option => Reflector::of($model)->findAttribute(TakesComments::class),
        );
    }
}
