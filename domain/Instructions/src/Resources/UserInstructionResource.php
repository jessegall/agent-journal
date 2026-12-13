<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A piece of instructions a user wrote, as the journal sends it out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class UserInstructionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $body,
        public readonly bool $isEnabled,
    ) {}
}
