<?php

declare(strict_types=1);

namespace App\Http\Enums;

/**
 * What happens to the data of an extension that is uninstalled.
 */
enum ExtensionDataChoice: string
{
    case Keep = 'keep';
    case Delete = 'delete';
}
