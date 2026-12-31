<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The code a terminal may start its program again with, as its digest.
 */
final class AllowTerminalRestartData extends CommandData
{
    public function __construct(
        #[Max(64)]
        public readonly string $codeDigest,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $codeDigest): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
