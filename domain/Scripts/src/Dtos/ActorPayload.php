<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as actor: the one its handler runs for.
 */
final class ActorPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.dtos.actor_payload.id')]
        public readonly string $id,
        #[Help('scripts.dtos.actor_payload.name')]
        public readonly string $name,
        #[Help('scripts.dtos.actor_payload.type')]
        public readonly string $type,
    ) {}
}
