<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why an actor holds a checkout: its own work, a journal child agent that only reads its parent's checkout, or a native
 * child working in its host's checkout.
 */
enum CheckoutRole: string
{
    use ComparesSelf;

    case Ordinary = 'ordinary';
    case Reader = 'reader';
    case Native = 'native';
}
