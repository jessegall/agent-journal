<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleLocation\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class LooseRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void {}
}
