<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordMomentData;
use Domain\Comments\Models\Comment;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment with its record and any answer, as a conversation shows it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class CommentMomentData extends RecordMomentData
{
    /**
     * The component that draws comments on a record.
     */
    private const string COMPONENT = 'components/chat/CommentBubble';

    /**
     * @param  PageComponentData  $component
     * @param  string  $about
     * @param  string  $label
     * @param  string  $title  the record the comment is on
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $href
     * @param  CommentExcerptData  $comment
     * @param  bool  $isUserComment  whether this is the user's own comment
     * @param  bool  $isResolved  whether what the comment asks is dealt with, which can be without an answer
     * @param  Option<CommentExcerptData>  $answer
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        public readonly string $title,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $href,
        public readonly CommentExcerptData $comment,
        public readonly bool $isUserComment,
        public readonly bool $isResolved,
        public readonly Option $answer,
    ) {
        parent::__construct($component, $about, $label);
    }

    /**
     * The comment on its record and any answer, with the label of the entry that shows them.
     *
     * @param  Comment  $shown
     * @param  ListPageItemData  $record
     * @param  CommentExcerptData  $comment
     * @param  bool  $isResolved
     * @param  Option<CommentExcerptData>  $answer
     * @return self
     */
    public static function of(
        Comment $shown,
        ListPageItemData $record,
        CommentExcerptData $comment,
        bool $isResolved,
        Option $answer,
    ): self {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);
        $label = __('comments.comment_label', ['number' => $shown->number]);

        $href = self::messageAddressOf($shown)
            ->orElse($record->href)
            ->getOrCall(static fn (): string => route('comments.show', $comment->id));

        return new self(
            $component,
            $shown->record,
            $label,
            $record->label,
            $record->icon,
            $href,
            $comment,
            $shown->id === $comment->id,
            $isResolved,
            $answer,
        );
    }

    /**
     * The chat opened at the message the comment is about; none for a comment on any other record.
     *
     * @param  Comment  $comment
     * @return Option<string>
     */
    private static function messageAddressOf(Comment $comment): Option
    {
        return $comment->message_id->map(static fn (string $messageId): string => route('chats.show', [
            'inbox' => RecordReference::fromText($comment->record)->id,
            'message' => $messageId,
        ]));
    }
}
