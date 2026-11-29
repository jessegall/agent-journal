<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * What the owner may do with a connected account now, as the server decides it from the account's status.
 */
enum IntegrationAccountAction: string
{
    case Disconnect = 'disconnect';
    case Reconnect = 'reconnect';
    case RetryCleanup = 'retry-cleanup';
}
