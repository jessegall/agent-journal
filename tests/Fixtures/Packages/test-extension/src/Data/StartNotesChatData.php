<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Where the agent of a chat about the notes works.
 */
final class StartNotesChatData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $project,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $project): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
