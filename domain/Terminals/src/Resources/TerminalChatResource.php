<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat started in a linked folder, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TerminalChatResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $ownerId
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $projectId
     * @param  string  $driverRunId
     * @param  string  $startCode
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isConnected
     * @param  Carbon  $connectedUntil
     * @param  int  $version
     * @param  Option<string>  $continueCode
     * @param  Option<string>  $continueSecretDigest
     * @param  Option<string>  $continueMachine
     * @param  Option<string>  $continueUntil
     * @param  bool  $isContinueAllowed
     * @param  bool  $skipsPermissions
     * @param  bool  $canType
     * @param  Option<ActorResource>  $agentActor
     * @param  Option<DriverRunResource>  $driverRun
     * @param  Option<InboxResource>  $inbox
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $ownerId,
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $driverRunId,
        public readonly string $startCode,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isConnected,
        public readonly Carbon $connectedUntil,
        public readonly int $version,
        public readonly Option $continueCode,
        public readonly Option $continueSecretDigest,
        public readonly Option $continueMachine,
        public readonly Option $continueUntil,
        public readonly bool $isContinueAllowed,
        public readonly bool $skipsPermissions,
        public readonly bool $canType,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $agentActor,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $driverRun,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
