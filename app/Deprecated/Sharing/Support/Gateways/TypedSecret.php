<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Support\Gateways\GatewaySecretStore;
/**
 * One secret field of the owner's gateway form: the secret's name and what the owner typed, empty when the field was
 * left blank to keep the stored secret.
 *
 * @deprecated
 */
final readonly class TypedSecret
{
    public function __construct(
        public string $name,
        public string $secretText,
    ) {}

    /**
     * Keeps what the owner typed under the secret's name; a blank field leaves the stored secret as it is.
     */
    public function storeIn(GatewaySecretStore $secrets): void
    {
        if (! $this->hasSecret()) {
            return;
        }

        $secrets->store($this->name, $this->secretText);
    }

    /** @phpstan-assert-if-true !'' $this->secretText */
    private function hasSecret(): bool
    {
        return $this->secretText !== '';
    }
}
