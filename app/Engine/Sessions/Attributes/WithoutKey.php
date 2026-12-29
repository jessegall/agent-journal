<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Sessions\MessageKeyFilter;
use Attribute;
use Closure;
use Override;
use SensitiveParameter;

/**
 * Checks that a text holds no access key of a well-known service.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class WithoutKey extends TextValidationAttribute
{
    /**
     * Fails a text with a key in it.
     */
    #[Override]
    protected function validateText(#[SensitiveParameter] string $text, Closure $fail): void
    {
        if (! MessageKeyFilter::allows($text)) {
            $fail(__('core.attributes.without_key.validate'));
        }
    }
}
