<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The request the owner saw and allows: the code its terminal shows.
 */
final class AllowTerminalChatContinuationData extends CommandData
{
    public function __construct(
        #[Max(16)]
        public readonly string $continueCode,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $continueCode): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
