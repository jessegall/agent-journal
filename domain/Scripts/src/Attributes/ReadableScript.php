<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use Attribute;
use Closure;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * Checks that a text is a script the journal can run.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ReadableScript extends TextValidationAttribute
{
    /**
     * Fails a script with every mistake it has, each with its line and what is wrong there.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        $parsed = ScriptParser::parse($text);

        foreach (ScriptValidator::problemsOf($parsed) as $problem) {
            $fail($problem->getMessage());
        }
    }
}
