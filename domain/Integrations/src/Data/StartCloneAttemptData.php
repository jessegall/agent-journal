<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The digest of the one-time token the next clone attempt sends the journal to get its login.
 */
final class StartCloneAttemptData extends JournalData
{
    public function __construct(
        #[Regex('/^[0-9a-f]{64}$/')]
        public readonly string $tokenDigest,
    ) {}
}
