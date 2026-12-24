<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What an invite is made with: the name of the chat it opens.
 */
final class CreateJournalInviteData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $label,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $label): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
