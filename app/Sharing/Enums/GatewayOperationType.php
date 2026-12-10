<?php

declare(strict_types=1);

namespace App\Sharing\Enums;

/**
 * What a gateway operation asks the supervisor to do with an endpoint: open it or close it.
 *
 * @deprecated
 */
enum GatewayOperationType: string
{
    case Open = 'open';
    case Close = 'close';
}
