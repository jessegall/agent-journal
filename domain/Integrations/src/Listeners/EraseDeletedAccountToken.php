<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Events\IntegrationAccountDeleted;

/**
 * Erases the sealed token of a deleted account, after the deletion commits.
 */
final readonly class EraseDeletedAccountToken
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Erases the token the deleted account held, when it held one.
     */
    public function handle(IntegrationAccountDeleted $event): void
    {
        foreach ($event->secretReference as $reference) {
            $this->secrets->erase($reference);
        }
    }
}
