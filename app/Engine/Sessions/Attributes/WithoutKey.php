<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Attributes;

use App\Engine\Sessions\MessageKeyFilter;
use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a text holds no access key of a well-known service.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class WithoutKey extends CustomValidationAttribute implements ValidationRule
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
     * Fails a text with a key in it.
     */
    #[Override]
    public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (is_string($value) && ! MessageKeyFilter::allows($value)) {
            $fail(__('core.attributes.without_key.validate'));
        }
    }
}
