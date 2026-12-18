<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A piece of instructions a user wrote, as the journal sends it out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class UserInstructionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $body
     * @param  bool  $isEnabled
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $textDigest
     * @param  Option<string>  $textActorId
     * @param  Option<ActorResource>  $textActor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $body,
        public readonly bool $isEnabled,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $textDigest = new None(),
        public readonly Option $textActorId = new None(),
        public readonly Option $textActor = new None(),
    ) {}
}
