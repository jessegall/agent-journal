<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * Where the agent of a chat about the notes works, and the profile it works by.
 */
final class StartNotesChatData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $project,
        #[Ulid]
        public readonly string|Optional $profile = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $project, string|Optional $profile = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
