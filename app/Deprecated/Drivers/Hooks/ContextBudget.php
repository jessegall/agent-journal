<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

/**
 * How many characters of reminders a context start may carry beyond the required ones (config
 * hooks.context_budget_characters).
 *
 * @deprecated
 */
final readonly class ContextBudget
{
    public function __construct(public int $characters) {}
}
