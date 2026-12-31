<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use Closure;
use Override;
use SensitiveParameter;

/**
 * Secrets that run a step of the test just before one is opened, as something that happens during a call does.
 */
final readonly class SecretsReadWith implements SecretStorage
{
    /**
     * @param  SecretStorage  $secrets  where the secrets are
     * @param  Closure(): mixed  $first  what happens before one is opened
     */
    public function __construct(
        private SecretStorage $secrets,
        private Closure $first,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function seal(#[SensitiveParameter] string $secret, string $owner): string
    {
        return $this->secrets->seal($secret, $owner);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(string $reference, string $owner): string
    {
        ($this->first)();

        return $this->secrets->open($reference, $owner);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $reference): void
    {
        $this->secrets->erase($reference);
    }
}
