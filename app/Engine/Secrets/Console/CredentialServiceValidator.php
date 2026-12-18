<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Console;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Illuminate\Console\Command;
use Override;
use SensitiveParameter;

/**
 * Seals a random value through the credentials service, opens it again and erases it, so an installation proves the
 * service works without printing any secret.
 */
final class CredentialServiceValidator extends Command
{
    /**
     * The owner the random value is sealed for, which no actor ever is.
     */
    private const string OWNER = 'journal:check-credentials';

    /**
     * How many random bytes the sealed value holds.
     */
    private const int VALUE_BYTES = 32;

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:check-credentials';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.secrets.console.credential_service_validator.description'));
    }

    /**
     * Gives success when the opened value equals the sealed one, and failure when it differs or the service fails.
     */
    public function handle(SecretStorage $secrets): int
    {
        $value = bin2hex(random_bytes(self::VALUE_BYTES));

        try {
            $opened = $this->roundTripOf($secrets, $value);
        } catch (SecretServiceUnreachable|SecretUnreadable) {
            return $this->failed();
        }

        if (! hash_equals($value, $opened)) {
            return $this->failed();
        }

        $this->info(__('core.engine.secrets.console.credential_service_validator.works'));

        return self::SUCCESS;
    }

    /**
     * The value as the service opens it again after sealing it; the sealed value is erased whether it opened or not.
     *
     * @param  SecretStorage  $secrets
     * @param  string  $value
     * @return string
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    private function roundTripOf(SecretStorage $secrets, #[SensitiveParameter] string $value): string
    {
        $reference = $secrets->seal($value, self::OWNER);

        try {
            return $secrets->open($reference, self::OWNER);
        } finally {
            $secrets->erase($reference);
        }
    }

    /**
     * Says the service failed, and gives failure.
     */
    private function failed(): int
    {
        $this->error(__('core.engine.secrets.console.credential_service_validator.failed'));

        return self::FAILURE;
    }
}
