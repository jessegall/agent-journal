<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The profile a step of the notes works on.
 */
final class NotesProfileData extends CommandData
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
