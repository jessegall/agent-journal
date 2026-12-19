<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;

/**
 * The digest of the one-time token a push container requests its login with.
 */
final class StartPushAttemptData extends CommandData
{
    public function __construct(public readonly string $tokenDigest) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $tokenDigest): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
