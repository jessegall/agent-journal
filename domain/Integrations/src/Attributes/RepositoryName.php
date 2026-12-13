<?php

declare(strict_types=1);

namespace Domain\Integrations\Attributes;

use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a text is the name of a repository, written as owner/name.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RepositoryName extends CustomValidationAttribute implements ValidationRule
{
    /**
     * owner/name, where neither part is a folder step such as . or ..
     */
    private const string PATTERN = '/^(?!\.{1,2}\/)(?!.*\/\.{1,2}$)[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/';

    /**
     * The attribute itself, which is the rule.
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule
    {
        return $this;
    }

    /**
     * Fails a text of any other form.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isRepository = preg_match(self::PATTERN, (string) $value) === 1;

        if (! $isRepository) {
            $fail(__('integrations.attributes.repository_name.validate', ['value' => $value]));
        }
    }
}
