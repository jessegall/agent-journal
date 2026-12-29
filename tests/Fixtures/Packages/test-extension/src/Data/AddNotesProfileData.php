<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The profile the one for the notes is made from.
 */
final class AddNotesProfileData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $profile,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $profile): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
