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
 * Checks that no two items of a list have the same name.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class DistinctNames extends CustomValidationAttribute implements ValidationRule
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
     * Fails the list at the first name that is there twice.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $names = array_column((array) $value, 'name');
        $distinct = array_unique($names);
        $repeated = array_diff_assoc($names, $distinct);

        foreach ($repeated as $name) {
            $fail(__('profiles.attributes.distinct_names.validate', ['name' => $name]));

            return;
        }
    }
}
