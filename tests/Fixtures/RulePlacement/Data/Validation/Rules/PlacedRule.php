<?php

declare(strict_types=1);

namespace Tests\Fixtures\RulePlacement\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class PlacedRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void {}
}
