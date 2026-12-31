<?php

declare(strict_types=1);

namespace App\Engine\States\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A frame of an actor's stack as it is sent out: which state it holds and where.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ActorFrameResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $parentId
     * @param  int  $depth
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ActorFrameResource>  $parent
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $parentId,
        public readonly int $depth,
        public readonly string $type,
        #[KeyedByName('the name of each property of the state')]
        public readonly array $data,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ActorFrame::class)]
        public readonly Option $parent,
    ) {}
}
