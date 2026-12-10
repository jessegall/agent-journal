<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Where a started driver runs: on the protected host, or entirely inside an admitted container.
 *
 * @deprecated
 */
enum ExecutionModeType: string
{
    case ProtectedHost = 'protected_host';
    case RequiredContainer = 'required_container';
}
