<?php

declare(strict_types=1);

namespace Domain\Comments\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Domain\Comments\Models\Comment;
use Override;

/**
 * Checks that a text names a record that can be commented on: every record but a comment, which is replied to.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class CommentableRecord extends TextValidationAttribute
{
    /**
     * Whether the record can be commented on.
     */
    public static function allows(RecordReference $record): bool
    {
        return ! $record->isOf(Comment::class);
    }

    /**
     * Fails a text that names a comment.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        $isComment = RecordReference::findInText($text)->filterNot(self::allows(...))->isDefined();

        if ($isComment) {
            $fail(__('comments.attributes.commentable_record.validate'));
        }
    }
}
