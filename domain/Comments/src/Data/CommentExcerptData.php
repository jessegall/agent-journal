<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Comments\Models\Comment;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The writer, text and quoted words of a comment as it appears in a conversation.
 */
#[TypeScript]
final class CommentExcerptData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $writerName
     * @param  string  $text
     * @param  Option<string>  $quote  the words the comment is about
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $writerName,
        public readonly string $text,
        public readonly Option $quote,
    ) {}

    /**
     * The comment with the name its writer shows and its text as users read it.
     */
    public static function of(Comment $comment, string $writerName, string $text): self
    {
        return new self($comment->id, $writerName, $text, $comment->quote);
    }
}
