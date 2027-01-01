<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The agent to give a program, and the program's key.
 */
final class RequestNotesProgramData extends CommandData
{
    public function __construct(
        #[Ulid, Exists('agents', 'actor_id')]
        public readonly string $actor,
        #[Max(120)]
        public readonly string $program,
    ) {}
}
