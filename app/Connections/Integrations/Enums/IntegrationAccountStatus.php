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

    /**
     * What the owner may do with an account in this status; a cleanup can be retried only while one is pending.
     *
     * @return list<IntegrationAccountAction>
     */
    public function actions(bool $isCleanupPending): array
    {
        return match ($this) {
            self::Active => [IntegrationAccountAction::Disconnect],
            self::ReconnectRequired => [
                IntegrationAccountAction::Reconnect,
                IntegrationAccountAction::Disconnect,
            ],
            self::Disconnecting => $isCleanupPending ? [IntegrationAccountAction::RetryCleanup] : [],
            self::Disconnected => [],
        };
    }

    /**
     * Whether the account still holds a grant a disconnect can stop.
     */
    public function isUsable(): bool
    {
        return $this === self::Active || $this === self::ReconnectRequired;
    }
}
