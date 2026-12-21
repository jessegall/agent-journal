<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageComponentData;
use App\Http\Moments\RecordMomentData;
use Domain\Comments\Models\Comment;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to a comment where a conversation shows it: the record it is on, the comment that was answered with the words
 * it is about, and the answer.
 */
#[TypeScript]
final class CommentMomentData extends RecordMomentData
{
    /**
     * The component that draws the answers to the comments on a record.
     */
    private const string COMPONENT = 'components/chat/CommentBubble';

    /**
     * @param  PageComponentData  $component
     * @param  string  $about
     * @param  string  $label
     * @param  string  $title  the record the comment is on
     * @param  Icon  $icon
     * @param  string  $href
     * @param  string  $commentId  the comment that was answered
     * @param  string  $writerName  who wrote it
     * @param  string  $question
     * @param  Option<string>  $quote
     * @param  string  $answer
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        public readonly string $title,
        public readonly Icon $icon,
        public readonly string $href,
        public readonly string $commentId,
        public readonly string $writerName,
        public readonly string $question,
        public readonly Option $quote,
        public readonly string $answer,
    ) {
        parent::__construct($component, $about, $label);
    }

    /**
     * The answer to the comment, on the record as its list shows it.
     */
    public static function ofAnswer(Comment $answer, Comment $asked, string $writerName, ListPageItemData $record): self
    {
        return new self(
            PageComponentData::ofPage(self::class, self::COMPONENT),
            $answer->record,
            __('comments.comment_label', ['number' => $answer->number]),
            $record->label,
            $record->icon,
            $record->href->getOrElse(route('comments.show', $asked->id)),
            $asked->id,
            $writerName,
            $asked->text,
            $asked->quote,
            $answer->text,
        );
    }
}
