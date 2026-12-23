<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;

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
     * How the checkout is named on a result: Shared checkout, the checkout the run verified, or the project folder.
     *
     * @param  Option<string>  $checkoutId  none for the linked folder
     * @return string
     */
    public function labelFor(Option $checkoutId = new None()): string
    {
        return match ($this) {
            self::Own => $checkoutId
                ->map(static fn (string $id): string => __('plugins.checkout.own', ['checkout' => $id]))
                ->getOrElse(__('plugins.checkout.linked_folder')),
            self::Shared => __('plugins.checkout.shared'),
        };
    }
}
