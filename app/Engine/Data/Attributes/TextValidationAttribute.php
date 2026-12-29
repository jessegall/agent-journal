<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * An attribute that checks what a text says. The type of the property refuses what is no text.
 */
abstract class TextValidationAttribute extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The attribute itself, which is the rule.
     *
     * @param  ValidationPath  $path
     * @return ValidationRule|list<string|ValidationRule>
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule|array
    {
        return $this;
    }

    /**
     * Checks the value when it is a text.
     */
    #[Override]
    final public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (is_string($value)) {
            $this->validateText($value, $fail);
        }
    }

    /**
     * Fails a text that does not say what it has to.
     *
     * @param  string  $text
     * @param  Closure(string): mixed  $fail
     */
    abstract protected function validateText(#[SensitiveParameter] string $text, Closure $fail): void;
}
