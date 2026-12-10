<?php

declare(strict_types=1);

namespace Domain\Rules\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use Domain\Rules\Models\Rule;

/**
 * Who may propose and review rules: the grants decide.
 */
final readonly class RulePolicy implements Policy
{
    public static function model(): string
    {
        return Rule::class;
    }
}
