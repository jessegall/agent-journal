<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Carbon\CarbonInterface;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\ReopenComment\ReopenCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Models\Comment;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment beside the text it is about: who wrote it and when, the words it quotes, and where a reply is sent.
 */
#[TypeScript]
final class PanelCommentData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $authorName
     * @param  CarbonInterface  $time
     * @param  string  $text
     * @param  string  $html  the text with its Markdown drawn
     * @param  Option<string>  $quote
     * @param  Option<string>  $quoteBefore  what stood right before those words
     * @param  Option<string>  $quoteAfter  what stood right after them
     * @param  Option<int>  $quoteStart  where they started in the plain text
     * @param  Option<string>  $messageId  the message of the chat it is about; none for a comment on any other record
     * @param  Option<string>  $replyHref  none for a reply, which is answered at the comment that starts the talk
     * @param  Option<string>  $resolveHref  none for a reply, which goes with the comment that starts the talk
     * @param  Option<string>  $reopenHref  puts the talk back once it is resolved; none for a reply
     * @param  bool  $isResolved
     * @param  Option<CommentDeliveryData>  $delivery  how far it has come at an agent; none for one the viewer did not
     *                                                 write or that was answered
     */
    public function __construct(
        public readonly string $key,
        public readonly string $authorName,
        public readonly CarbonInterface $time,
        public readonly string $text,
        public readonly string $html,
        public readonly Option $quote,
        public readonly Option $quoteBefore,
        public readonly Option $quoteAfter,
        public readonly Option $quoteStart,
        public readonly Option $messageId,
        public readonly Option $replyHref,
        public readonly Option $resolveHref,
        public readonly Option $reopenHref,
        public readonly bool $isResolved,
        public readonly Option $delivery,
    ) {}

    /**
     * The comment as the panel shows it, with its text as users read it; only the one that starts a talk can be replied to
     * and resolved.
     */
    public static function ofComment(Comment $comment, string $authorName, string $text): self
    {
        $panelComment = self::from([
            'key' => $comment->id,
            'authorName' => $authorName,
            'time' => $comment->created_at,
            'text' => $text,
            'html' => SafeMarkdown::htmlOf($text, LineBreakStyle::Kept),
            'quote' => $comment->quote,
            'quoteBefore' => $comment->quote_before,
            'quoteAfter' => $comment->quote_after,
            'quoteStart' => $comment->quote_start,
            'messageId' => $comment->message_id,
            'isResolved' => $comment->is_resolved,
        ]);

        if ($comment->parent_comment_id->isDefined()) {
            return $panelComment;
        }

        return $panelComment->asStartOfTalk($comment);
    }

    /**
     * Whether it starts a talk that is not dealt with; only the start of a talk can be replied to.
     */
    public function startsOpenTalk(): bool
    {
        return $this->replyHref->isDefined() && ! $this->isResolved;
    }

    /**
     * The same comment for someone who may not reply to it.
     */
    public function withoutReplying(): self
    {
        return clone ($this, ['replyHref' => new None()]);
    }

    /**
     * The same comment with how far it has come.
     *
     * @param  Option<CommentDeliveryData>  $delivery
     * @return self
     */
    public function withDelivery(Option $delivery): self
    {
        return clone ($this, ['delivery' => $delivery]);
    }

    /**
     * The same comment with where a reply is sent and where its talk is ended.
     */
    private function asStartOfTalk(Comment $comment): self
    {
        $replyHref = self::replyAddressOf($comment);
        $resolveHref = self::quietAddressOf(ResolveCommentCommand::class, $comment);
        $reopenHref = self::quietAddressOf(ReopenCommentCommand::class, $comment);

        return clone ($this, [
            'replyHref' => new Some($replyHref),
            'resolveHref' => new Some($resolveHref),
            'reopenHref' => new Some($reopenHref),
        ]);
    }

    /**
     * The address a reply to the comment is sent to.
     */
    private static function replyAddressOf(Comment $comment): string
    {
        return ReaderActionAddress::withoutRecord(CreateCommentCommand::class, [
            'record' => $comment->record,
            'parentCommentId' => $comment->id,
            ...ReaderActionAddress::QUIET,
        ]);
    }

    /**
     * The address that runs the command on the comment without a notice.
     *
     * @param  class-string<CommentCommand>  $command
     * @param  Comment  $comment
     * @return string
     */
    private static function quietAddressOf(string $command, Comment $comment): string
    {
        return ReaderActionAddress::of($command, $comment->id, ReaderActionAddress::QUIET);
    }
}
