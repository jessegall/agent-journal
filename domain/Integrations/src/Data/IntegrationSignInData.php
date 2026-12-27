<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapName;

/**
 * How an account of the service signs in: its format, the read that names the account and the fields it reads.
 */
final class IntegrationSignInData extends JournalData
{
    public function __construct(
        public readonly string $format,
        public readonly string $identity,
        public readonly string $subject,
        public readonly string $login,
        #[MapName('cli')]
        public readonly bool $supportsCli,
    ) {}
}
