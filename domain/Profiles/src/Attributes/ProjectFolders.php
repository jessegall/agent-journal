<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that each folder of a list is named from the root of the project and stays inside it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ProjectFolders extends CustomValidationAttribute implements ValidationRule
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
     * Fails the list at its first folder outside the project.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ((array) $value as $folder) {
            $segments = explode('/', $folder);
            $isOutside = str_starts_with($folder, '/') || in_array('..', $segments, true);

            if ($isOutside) {
                $fail("A folder of a profile is named from the root of the project, such as docs, not \"{$folder}\".");

                return;
            }
        }
    }
}
