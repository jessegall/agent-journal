<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationFormat;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * How a service file says an account signs in: its format, the read that names the account and the fields it reads.
 */
final class IntegrationSignInData extends JournalData
{
    public function __construct(
        public readonly IntegrationFormat $format,
        #[Max(200)]
        public readonly string $identity,
        #[Regex('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/')]
        public readonly string $subject,
        #[Regex('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/')]
        public readonly string $login,
        #[MapName('cli')]
        public readonly bool $supportsCli,
    ) {}

    /**
     * Whether a read's source fits the service's way of reading.
     */
    public function accepts(string $source): bool
    {
        return $this->format->accepts($source);
    }
}
