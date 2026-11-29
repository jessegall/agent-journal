<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where a connected provider account stands.
 */
enum IntegrationAccountStatus: string
{
    case Active = 'active';
    case ReconnectRequired = 'reconnect-required';
    case Disconnecting = 'disconnecting';
    case Disconnected = 'disconnected';
}
