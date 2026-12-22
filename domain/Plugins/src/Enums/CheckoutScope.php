<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whose checkout a run checked: one only its agent works in, or one the agent shares with its native subagents, of
 * which no hook can tell who made which edit.
 */
enum CheckoutScope: string
{
    use ComparesSelf;

    case Own = 'own';
    case Shared = 'shared';

    /**
     * How the checkout is named on a result: Shared checkout, or the checkout the run verified.
     */
    public function labelFor(string $checkoutId): string
    {
        return match ($this) {
            self::Own => __('plugins.checkout.own', ['checkout' => $checkoutId]),
            self::Shared => __('plugins.checkout.shared'),
        };
    }
}
