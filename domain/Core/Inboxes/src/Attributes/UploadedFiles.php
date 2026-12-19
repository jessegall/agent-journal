<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Attributes;

use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that every item of a list is an uploaded file.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class UploadedFiles extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The attribute itself, which is the rule.
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule
    {
        return $this;
    }

    /**
     * Fails the list when one of its items is something else.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isFileList = array_all((array) $value, static fn (mixed $file): bool => $file instanceof UploadedFile);

        if (! $isFileList) {
            $fail(__('inboxes.attributes.uploaded_files.validate'));
        }
    }
}
