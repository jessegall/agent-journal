<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;

/**
 * Opens an account's sealed token, refusing with what a person can do: connect again when the token cannot be read,
 * try again when the store cannot be reached.
 */
final readonly class IntegrationSecretReader
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * The token sealed under the reference for its owner.
     */
    public function open(string $reference, string $owner): string
    {
        try {
            return $this->secrets->open($reference, $owner);
        } catch (SecretUnreadable $unreadable) {
            throw IntegrationAccountRefused::reconnect($unreadable);
        } catch (SecretServiceUnreachable $unreachable) {
            throw IntegrationAccountRefused::retry($unreachable);
        }
    }
}
