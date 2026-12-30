<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderAdditionData;
use App\Http\Enums\ReaderPart;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Comments\Data\CommentTalkData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentPanelBuilder;
use Override;

/**
 * Adds to the page of a comment the record it is on, by its title, and the talk it stands in, with the words it is about.
 */
final readonly class CommentTalkExtension implements ReaderExtension
{
    public function __construct(private RecordTypeRegistry $recordTypes, private CommentPanelBuilder $panels) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function part(): ReaderPart
    {
        return ReaderPart::Comments;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData
    {
        if (! $record->isOf(Comment::class)) {
            return $added;
        }

        $comment = Comment::query()->findOrFail($record->id);
        $commented = $this->recordOf($comment);
        $href = $commented->flatMap(self::addressIn(?, $comment));
        $talk = CommentTalkData::ofPanel($this->panels->talkPanelOf($comment), $href);

        $shownWith = $added;

        foreach ($commented as $shown) {
            $shownWith = self::withRecord($shownWith, $shown, $href);
        }

        return $shownWith->withSectionPart($talk);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(Comment::class)) {
            return [CommentEvent::class];
        }

        return [];
    }

    /**
     * The record the comment is on; none once it is gone.
     *
     * @param  Comment  $comment
     * @return Option<RootModel>
     */
    private function recordOf(Comment $comment): Option
    {
        $records = $this->recordTypes->findRecords([RecordReference::fromText($comment->record)]);

        return Option::fromValue(collect($records)->first());
    }

    /**
     * The part with the title of the record, linked to where the comment stands in it.
     *
     * @param  ReaderAdditionData  $added
     * @param  RootModel  $record
     * @param  Option<string>  $href
     * @return ReaderAdditionData
     */
    private static function withRecord(ReaderAdditionData $added, RootModel $record, Option $href): ReaderAdditionData
    {
        if (! $record instanceof ListedRecord) {
            return $added;
        }

        $label = __('comments.reader_record');
        $title = $record->toListItem()->label;

        return $href
            ->map(static fn (string $address): ReaderAdditionData => $added->withLinkedField($label, $title, $address))
            ->getOrElse($added->withField($label, $title));
    }

    /**
     * Where the talk of the comment stands on the page of the record: at its words, or at the message of a chat; none for
     * a record without a page.
     *
     * @param  RootModel  $record
     * @param  Comment  $comment
     * @return Option<string>
     */
    private static function addressIn(RootModel $record, Comment $comment): Option
    {
        if (! $record instanceof AddressedRecord) {
            return Option::fromValue(null);
        }

        $startId = $comment->parent_comment_id->getOrElse($comment->id);

        $anchor = $comment->message_id
            ->map(static fn (string $messageId): string => "message-{$messageId}")
            ->getOrElse("words-{$startId}");

        return Option::fromValue("{$record->address()}#{$anchor}");
    }
}
