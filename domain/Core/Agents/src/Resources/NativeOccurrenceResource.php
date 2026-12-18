<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One run of a native child as it is sent out: the child, its host's run and where it stands.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class NativeOccurrenceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $hostActorId
     * @param  string  $driverRunId
     * @param  Option<string>  $childId
     * @param  string  $sessionDigest
     * @param  string  $occurrence
     * @param  int  $sequence
     * @param  NativeStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DriverRunResource>  $driverRun
     * @param  Option<ActorResource>  $hostActor
     * @param  Option<AgentResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $hostActorId,
        public readonly string $driverRunId,
        public readonly Option $childId,
        public readonly string $sessionDigest,
        public readonly string $occurrence,
        public readonly int $sequence,
        public readonly NativeStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $driverRun,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $hostActor,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $root,
    ) {}
}
