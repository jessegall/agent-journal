<?php

declare(strict_types=1);

namespace Domain\Integrations\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use Attribute;
use Closure;
use Override;

/**
 * Checks that a text is the name of a repository, written as owner/name.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RepositoryName extends TextValidationAttribute
{
    /**
     * owner/name, where neither part is a folder step such as . or ..
     */
    private const string PATTERN = '/^(?!\.{1,2}\/)(?!.*\/\.{1,2}$)[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/';

    /**
     * Fails a text of any other form.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        $isRepository = preg_match(self::PATTERN, $text) === 1;

        if (! $isRepository) {
            $fail(__('integrations.attributes.repository_name.validate', ['value' => $text]));
        }
    }
}
