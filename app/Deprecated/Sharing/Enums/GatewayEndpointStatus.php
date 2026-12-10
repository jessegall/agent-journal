<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Enums;

/**
 * Where one endpoint version of a gateway stands: being opened, serving, being closed or closed for good.
 *
 * @deprecated
 */
enum GatewayEndpointStatus: string
{
    case Opening = 'opening';
    case Open = 'open';
    case Closing = 'closing';
    case Closed = 'closed';
}
