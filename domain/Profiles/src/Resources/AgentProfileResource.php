<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An agent of a profile as it is sent out.
 */
#[Generated('resource-shapes')]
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
        public readonly string $id,
        public readonly string $profileId,
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Profile::class)]
        public readonly Option $root,
    ) {}
}
