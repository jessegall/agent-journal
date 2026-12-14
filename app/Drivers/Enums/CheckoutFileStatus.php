<?php

declare(strict_types=1);

namespace App\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the file reader of an agent's folder found, as the first line of what it printed.
 */
enum CheckoutFileStatus: string
{
    use ComparesSelf;
    case File = 'file';
    case Missing = 'missing';
    case TooLarge = 'too_large';
    case TooMany = 'too_many';
    case Outside = 'outside';
    case Written = 'written';
    case Changed = 'changed';
    case Private = 'private';
}
