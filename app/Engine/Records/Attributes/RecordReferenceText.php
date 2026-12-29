<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Override;

/**
 * Checks that a text names a record: its type and its id.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RecordReferenceText extends TextValidationAttribute
{
    /**
     * Fails a text that names none.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        try {
            RecordReference::fromText($text);
        } catch (RecordReferenceMalformed $malformed) {
            $fail($malformed->getMessage());
        }
    }
}
