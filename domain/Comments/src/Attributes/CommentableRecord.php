<?php

declare(strict_types=1);

namespace Domain\Comments\Attributes;

use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Domain\Comments\Models\Comment;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a text names a record that can be commented on: every record but a comment, which is replied to.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class CommentableRecord extends CustomValidationAttribute implements ValidationRule
{
    /**
     * Whether the record can be commented on.
     */
    public static function allows(RecordReference $record): bool
    {
        return ! $record->isOf(Comment::class);
    }

    /**
     * The attribute itself, which is the rule.
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule
    {
        return $this;
    }

    /**
     * Fails a text that names a comment.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isComment = RecordReference::findInText((string) $value)->filterNot(self::allows(...))->isDefined();

        if ($isComment) {
            $fail(__('comments.attributes.commentable_record.validate'));
        }
    }
}
