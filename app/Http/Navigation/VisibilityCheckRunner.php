<?php

declare(strict_types=1);

namespace App\Http\Navigation;

use App\Access\Dtos\Ability;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Asks the Gate whether whoever acts holds each ability a declaration names to be seen, stopping at the first refusal.
 */
final readonly class VisibilityCheckRunner
{
    public function __construct(private Gate $gate) {}

    /**
     * @param  list<Ability>  $abilities
     */
    public function allow(array $abilities): bool
    {
        return array_all($abilities, fn (Ability $ability) => $ability->isAllowedBy($this->gate));
    }
}
