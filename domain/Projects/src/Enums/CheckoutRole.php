<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why an actor holds a checkout: its own work, or a native child working in its host's checkout.
 */
enum CheckoutRole: string
{
    use ComparesSelf;

    case Ordinary = 'ordinary';
    case Native = 'native';
}
