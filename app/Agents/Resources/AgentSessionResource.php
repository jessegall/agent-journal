<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStackRecord;
use App\Drivers\DriverKey;
use App\Mcp\Resources\RetainedPageResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Resources\HostMachineFolderResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Models\SessionDriver;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\SessionDriverResource;
use App\Sessions\Resources\SessionPolicyResource;
use App\Sessions\Resources\SessionProjectResource;
use App\Sessions\Resources\SessionSwitchResource;
use App\Sessions\Resources\SessionTokenResource;
use App\Sessions\Resources\SessionTurnResource;
use App\Sessions\Resources\StopVerificationResource;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Models\SkillGeneration;
use App\Skills\Resources\SkillGenerationResource;
use App\Skills\Resources\SkillReadEntryResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent session as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class AgentSessionResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  list<string>  $skillKeys
     * @param  RelatedResource<AgentResource>  $agent
     * @param  Collection<int, AgentRestartResource>  $agentRestarts
     * @param  RelatedResource<AgentStackRecordResource>  $authorizedStack
     * @param  RelatedResource<SessionDriverResource>  $driver
     * @param  RelatedResource<HostMachineFolderResource>  $hostMachineFolder
     * @param  RelatedResource<SessionTurnResource>  $liveTurn
     * @param  Collection<int, StopVerificationResource>  $passedUncertifiedStopVerifications
     * @param  RelatedResource<SessionPolicyResource>  $policy
     * @param  Collection<int, SessionProjectResource>  $projects
     * @param  Collection<int, RetainedPageResource>  $retainedPages
     * @param  RelatedResource<SessionTokenResource>  $sessionToken
     * @param  RelatedResource<SkillGenerationResource>  $skillGeneration
     * @param  Collection<int, SkillReadEntryResource>  $skillReadEntries
     * @param  RelatedResource<AgentStackRecordResource>  $stack
     * @param  Collection<int, StopVerificationResource>  $stopVerifications
     * @param  RelatedResource<SessionSwitchResource>  $switch
     * @param  Collection<int, SessionTurnResource>  $turns
     * @param  Collection<int, SessionTurnResource>  $unwatchedTurns
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly DriverKey $driverKey,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
        public readonly StartProfileKey|null $profileKey,
        #[MapInputName('profile_revision')]
        public readonly int|null $startRevision,
        public readonly string|null $turnFailure,
        #[Ulid]
        public readonly string|null $skillGenerationId,
        public readonly array $skillKeys,
        public readonly TurnStatus $turnStatus,
        public readonly SessionStatus $status,
        public readonly CarbonImmutable|null $endedAt,
        public readonly CarbonImmutable|null $departureRequestedAt,
        public readonly CarbonImmutable|null $lastHeartbeatAt,
        public readonly CarbonImmutable|null $gitObservedAt,
        public readonly string|null $startCommit,
        public readonly string|null $startBranch,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[DataCollectionOf(AgentRestartResource::class)]
        public readonly Collection $agentRestarts = new Collection(),
        #[RelatedResourceOf(AgentStackRecord::class)]
        public readonly RelatedResource $authorizedStack = new RelatedResource(),
        #[RelatedResourceOf(SessionDriver::class)]
        public readonly RelatedResource $driver = new RelatedResource(),
        #[RelatedResourceOf(HostMachineFolder::class)]
        public readonly RelatedResource $hostMachineFolder = new RelatedResource(),
        #[RelatedResourceOf(SessionTurn::class)]
        public readonly RelatedResource $liveTurn = new RelatedResource(),
        #[DataCollectionOf(StopVerificationResource::class)]
        public readonly Collection $passedUncertifiedStopVerifications = new Collection(),
        #[RelatedResourceOf(SessionPolicy::class)]
        public readonly RelatedResource $policy = new RelatedResource(),
        #[DataCollectionOf(SessionProjectResource::class)]
        public readonly Collection $projects = new Collection(),
        #[DataCollectionOf(RetainedPageResource::class)]
        public readonly Collection $retainedPages = new Collection(),
        #[RelatedResourceOf(SessionToken::class)]
        public readonly RelatedResource $sessionToken = new RelatedResource(),
        #[RelatedResourceOf(SkillGeneration::class)]
        public readonly RelatedResource $skillGeneration = new RelatedResource(),
        #[DataCollectionOf(SkillReadEntryResource::class)]
        public readonly Collection $skillReadEntries = new Collection(),
        #[RelatedResourceOf(AgentStackRecord::class)]
        public readonly RelatedResource $stack = new RelatedResource(),
        #[DataCollectionOf(StopVerificationResource::class)]
        public readonly Collection $stopVerifications = new Collection(),
        #[RelatedResourceOf(SessionSwitch::class)]
        public readonly RelatedResource $switch = new RelatedResource(),
        #[DataCollectionOf(SessionTurnResource::class)]
        public readonly Collection $turns = new Collection(),
        #[DataCollectionOf(SessionTurnResource::class)]
        public readonly Collection $unwatchedTurns = new Collection(),
    ) {}
}
