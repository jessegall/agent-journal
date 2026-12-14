<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a terminal sends to take up an offline chat: the code it shows its user, the digest of the secret it asks with
 * again, and the name of its machine.
 */
final class RequestTerminalChatContinuationData extends JournalData
{
    public function __construct(
        #[Max(16)]
        public readonly string $continueCode,
        #[Max(64)]
        public readonly string $continueSecretDigest,
        #[Max(200)]
        public readonly string $continueMachine,
    ) {}
}
