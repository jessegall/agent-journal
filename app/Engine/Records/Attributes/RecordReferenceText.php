<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a text names a record: its type and its id.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RecordReferenceText extends CustomValidationAttribute implements ValidationRule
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
     * Fails a text that names none.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            RecordReference::fromText((string) $value);
        } catch (RecordReferenceMalformed $malformed) {
            $fail($malformed->getMessage());
        }
    }
}
