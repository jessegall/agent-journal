<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new note is made with.
 */
final class CreateNoteData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The note title checked by its rules.
     */
    public static function new(string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
