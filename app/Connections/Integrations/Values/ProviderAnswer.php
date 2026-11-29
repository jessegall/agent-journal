<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Exceptions\IntegrationAttemptRefused;

/**
 * What a provider's return to the callback origin carries: the attempt's state, and either its code or a refusal.
 * A field the provider did not send is empty.
 */
final readonly class ProviderAnswer
{
    public function __construct(public string $state, public string $code, public string $error) {}

    public function isRefusal(): bool
    {
        return $this->error !== '';
    }

    /**
     * The code to exchange.
     *
     * @throws IntegrationAttemptRefused when the return carries no code
     */
    public function requiredCode(): string
    {
        if ($this->code === '') {
            throw IntegrationAttemptRefused::stateMismatch();
        }

        return $this->code;
    }
}
