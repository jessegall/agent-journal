<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A piece of instructions a user wrote, as the journal sends it out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class UserInstructionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $textActorId
     * @param  string  $name
     * @param  string  $body
     * @param  Option<string>  $textDigest
     * @param  bool  $isEnabled
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ActorResource>  $textActor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly Option $textActorId,
        public readonly string $name,
        public readonly string $body,
        public readonly Option $textDigest,
        public readonly bool $isEnabled,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $textActor,
    ) {}
}
