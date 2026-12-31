<?php

declare(strict_types=1);

namespace Domain\Code\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The chat one person chose for the editor of one project.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class CodeChatChoiceResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $actorId,
        public readonly string $inboxId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
