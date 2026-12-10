<?php

declare(strict_types=1);

namespace App\Access\Enums;

/**
 * The form of a host operand: a file path, a network destination, or a journal record a scoped grant names.
 *
 * @deprecated
 */
enum ResourceType: string
{
    case Path = 'path';
    case Destination = 'destination';
    case Record = 'record';
}
