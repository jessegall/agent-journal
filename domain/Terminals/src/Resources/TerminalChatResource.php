<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat started in a linked folder, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TerminalChatResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $projectId,
    ) {}
}
