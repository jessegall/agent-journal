<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A repository on the list of a chat, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatRepositoryResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $host
     * @param  string  $owner
     * @param  Option<string>  $name
     * @param  Option<string>  $projectId
     * @param  string  $actorId
     * @param  Option<Carbon>  $removedAt
     * @param  Option<string>  $removedByActorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $host,
        public readonly string $owner,
        public readonly Option $name,
        public readonly Option $projectId,
        public readonly string $actorId,
        public readonly Option $removedAt,
        public readonly Option $removedByActorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
