<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A fresh token of the account's own identity, with the fingerprint of the reads the person approved and of the reads
 * the account held when the page was shown.
 */
final class RenewIntegrationAccountData extends JournalData
{
    public function __construct(
        #[Max(255)]
        #[SensitiveParameter]
        public readonly string $token,
        #[Max(64)]
        public readonly string $approval,
        #[Max(64)]
        public readonly string $previous,
    ) {}
}
