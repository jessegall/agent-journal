<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\CreationFieldType;
use App\Http\Pages\Contracts\ReaderAddition;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Models\Comment;

/**
 * The comments on a record, oldest first, and the action that comments on it, added to the record's reader; a
 * comment's own reader gets none.
 */
final readonly class CommentsReaderAddition implements ReaderAddition
{
    /**
     * The word on the reader's Comment button.
     */
    public const string COMMENT_LABEL = 'Comment';

    private const string SECTION = 'Comments';

    private const string COMMENT_TYPE = 'comment';

    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        $isComment = $record->type === self::COMMENT_TYPE;

        if ($isComment) {
            return $reader;
        }

        return $this->withComments($reader, $record->toText());
    }

    /**
     * The reader with the Comment action, and the comments on the record when it has some.
     */
    private function withComments(RecordReaderData $reader, string $record): RecordReaderData
    {
        $lines = self::linesOn($record);
        $form = self::formFor($record);
        $withAction = $reader->withSecondaryFormAction(self::COMMENT_LABEL, $form);

        if ($lines === []) {
            return $withAction;
        }

        return $withAction->withSection(self::SECTION, $lines);
    }

    /**
     * The reader line of each comment on the record, oldest first.
     *
     * @return list<ReaderLineData>
     */
    private static function linesOn(string $record): array
    {
        $comments = Comment::query()->onRecord($record)->oldestNumberFirst()->get();
        $numbers = $comments->pluck('number', 'id')->all();

        return $comments->map(static fn (Comment $comment) => $comment->toReaderLine($numbers))->values()->all();
    }

    /**
     * The form that writes a comment on the record.
     */
    private static function formFor(string $record): CreationFormData
    {
        $url = ReaderActionAddress::withoutRecord(CreateCommentCommand::class, ['record' => $record]);

        $fields = [CreationFieldData::from([
            'name' => 'text',
            'label' => self::COMMENT_LABEL,
            'type' => CreationFieldType::Multiline,
            'placeholder' => 'What you want to say',
        ])];

        return CreationFormData::of('comments.create', self::COMMENT_LABEL, $fields, self::COMMENT_LABEL, $url);
    }
}
