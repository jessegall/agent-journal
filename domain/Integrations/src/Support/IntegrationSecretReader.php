<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Opens an account's sealed token, refusing with what a user can do: connect again when the token cannot be read,
 * try again when the store cannot be reached.
 */
#[Scoped]
final readonly class IntegrationSecretReader
{
    public function __construct(private SecretStorage $secrets, private ServiceSwitchReader $switches) {}

    /**
     * The token the permit is for, to send to the server; refused for a service that is off for the whole journal.
     */
    public function open(KeyPermit $permit, string $host): string
    {
        $this->switches->assertOn($permit->provider);

        $reference = $permit->referenceFor($host);

        try {
            return $this->secrets->open($reference, $permit->owner);
        } catch (SecretUnreadable $unreadable) {
            throw IntegrationAccountRefused::reconnect($unreadable);
        } catch (SecretServiceUnreachable $unreachable) {
            throw IntegrationAccountRefused::retry($unreachable);
        }
    }
}
