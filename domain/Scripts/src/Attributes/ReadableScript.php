<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use Attribute;
use Closure;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Language\ScriptValidator;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a text is a script the journal can run.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ReadableScript extends CustomValidationAttribute implements ValidationRule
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
     * Fails a script with a mistake, with the line and what is wrong there.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $parsed = ScriptParser::parse((string) $value);

            ScriptValidator::validate($parsed);
        } catch (ScriptSyntaxError $error) {
            $fail($error->getMessage());
        }
    }
}
