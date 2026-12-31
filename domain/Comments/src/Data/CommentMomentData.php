<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordMomentData;
use Domain\Comments\Models\Comment;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment with its answers and the record they are on, as a conversation shows them.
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
     * @param  PanelCommentData  $comment  the comment that starts the talk
     * @param  bool  $isUserComment  whether a user wrote that comment
     * @param  list<PanelCommentData>  $replies  the answers to it, the oldest first
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        public readonly string $title,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $href,
        public readonly PanelCommentData $comment,
        public readonly bool $isUserComment,
        #[DataCollectionOf(PanelCommentData::class)]
        public readonly array $replies,
    ) {
        parent::__construct($component, $about, $label);
    }

    /**
     * The talk on its record, with the label of the entry that shows it.
     *
     * @param  Comment  $start
     * @param  ListPageItemData  $record
     * @param  PanelCommentData  $comment
     * @param  bool  $isUserComment
     * @param  list<PanelCommentData>  $replies
     * @return self
     */
    public static function of(
        Comment $start,
        ListPageItemData $record,
        PanelCommentData $comment,
        bool $isUserComment,
        array $replies,
    ): self {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);
        $label = __('comments.comment_label', ['number' => $start->number]);

        $href = $start->messageAddress()
            ->orElse($record->href)
            ->getOrCall(static fn (): string => route('comments.show', $start->id));

        return new self(
            $component,
            $start->record,
            $label,
            $record->label,
            $record->icon,
            $href,
            $comment,
            $isUserComment,
            $replies,
        );
    }
}
