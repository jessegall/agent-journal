<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The digest of the one-time token the next clone attempt sends the journal to get its login.
 */
final class StartCloneAttemptData extends CommandData
{
    public function __construct(
        #[Regex('/^[0-9a-f]{64}$/')]
        public readonly string $tokenDigest,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $tokenDigest): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
