<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a terminal sends to take up an offline chat: the code it shows its user, the digest of the secret it presents
 * again, the name of its machine, and whether its owner allowed it before, as one that starts again.
 */
final class RequestTerminalChatContinuationData extends CommandData
{
    public function __construct(
        #[Max(16)]
        public readonly string $continueCode,
        #[Max(64)]
        public readonly string $continueSecretDigest,
        #[Max(200)]
        public readonly string $continueMachine,
        public readonly bool $isContinueAllowed = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $continueCode,
        string $continueSecretDigest,
        string $continueMachine,
        bool $isContinueAllowed = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
