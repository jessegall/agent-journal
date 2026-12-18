<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An agent of a profile as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentProfileResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProfileResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $root = new None(),
    ) {}
}
