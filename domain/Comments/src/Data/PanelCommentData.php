<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Carbon\CarbonInterface;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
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
     * @param  Option<string>  $quote
     * @param  Option<string>  $replyHref  none for a reply, which is answered at the comment that starts the talk
     * @param  Option<string>  $resolveHref  none for a reply, which goes with the comment that starts the talk
     */
    public function __construct(
        public readonly string $key,
        public readonly string $authorName,
        public readonly CarbonInterface $time,
        public readonly string $text,
        public readonly Option $quote,
        public readonly Option $replyHref,
        public readonly Option $resolveHref,
    ) {}

    /**
     * The comment as the panel shows it; only the one that starts a talk can be replied to and resolved.
     */
    public static function ofComment(Comment $comment, string $authorName): self
    {
        $panelComment = self::from([
            'key' => $comment->id,
            'authorName' => $authorName,
            'time' => $comment->created_at,
            'text' => $comment->text,
            'quote' => $comment->quote,
        ]);

        if ($comment->parent_comment_id->isDefined()) {
            return $panelComment;
        }

        return $panelComment->asStartOfTalk($comment);
    }

    /**
     * The same comment with where a reply is sent and where its talk is ended.
     */
    private function asStartOfTalk(Comment $comment): self
    {
        $replyHref = self::replyAddressOf($comment);
        $resolveHref = self::resolveAddressOf($comment);

        return clone ($this, [
            'replyHref' => new Some($replyHref),
            'resolveHref' => new Some($resolveHref),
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
     * The address that ends the talk the comment starts.
     */
    private static function resolveAddressOf(Comment $comment): string
    {
        return ReaderActionAddress::of(ResolveCommentCommand::class, $comment->id, ReaderActionAddress::QUIET);
    }
}
