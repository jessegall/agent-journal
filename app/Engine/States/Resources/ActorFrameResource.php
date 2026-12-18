<?php

declare(strict_types=1);

namespace App\Engine\States\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A frame of an actor's stack as it is sent out: which state it holds and where.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorFrameResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $depth
     * @param  string  $type
     * @param  array<array-key, mixed>  $data
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $parentId
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $depth,
        public readonly string $type,
        public readonly array $data,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $parentId = new None(),
    ) {}
}
