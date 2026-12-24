<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What another journal is joined with: the link of its invite.
 */
final class JoinJournalData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(500)]
        #[SensitiveParameter]
        public readonly string $link,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(#[SensitiveParameter] string $link): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
