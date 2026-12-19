<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of an agent's session as the page showed it, so a change made since is not forgotten unseen.
 */
final class SessionVersionData extends CommandData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
