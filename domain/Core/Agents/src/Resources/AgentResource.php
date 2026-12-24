<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\NativeOccurrence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An agent as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentResource extends JournalResource implements ActionNotice, AgentContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $accountId
     * @param  Option<string>  $parentId
     * @param  Option<string>  $ownerActorId
     * @param  int  $number
     * @param  string  $name
     * @param  class-string<Driver>  $driver
     * @param  DriverModel  $model
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  DriverEffort  $effort
     * @param  Option<SubagentType>  $subagentType
     * @param  Option<string>  $originSubject
     * @param  Option<string>  $nativeKey
     * @param  int  $compactWindow  how many tokens its context holds before it is compacted; 0 leaves it to the driver
     * @param  Option<string>  $branch  the Git branch it works on; none outside Git
     * @param  Option<CopyLagData>  $copyLag  how far its own copy lies behind the branch it was made from
     * @param  Option<string>  $role  what it is there for, such as Code reviewer
     * @param  Option<UsedChoiceData>  $usedChoice  what its last turn ran on; none for an agent that had none yet
     * @param  bool  $isDismissed
     * @param  Option<Collection<int, AgentResource>>  $children
     * @param  Option<NativeOccurrenceResource>  $nativeOccurrence
     * @param  Option<AgentResource>  $parent
     * @param  bool  $isNative
     * @param  bool  $worksInAgentContainer
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $accountId,
        public readonly Option $parentId,
        public readonly Option $ownerActorId,
        public readonly int $number,
        public readonly string $name,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        public readonly DriverModel $model,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly DriverEffort $effort,
        public readonly Option $subagentType,
        public readonly Option $originSubject,
        public readonly Option $nativeKey,
        public readonly int $compactWindow,
        public readonly Option $branch,
        #[Hidden]
        public readonly Option $copyLag,
        public readonly Option $role,
        #[Hidden]
        public readonly Option $usedChoice,
        public readonly bool $isDismissed,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $children,
        #[RelatedResourceOf(NativeOccurrence::class)]
        public readonly Option $nativeOccurrence,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $parent,
        public readonly bool $isNative = false,
        public readonly bool $worksInAgentContainer = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->actorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    /**
     * The notice that says the agent is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('agents.resource.action_notice', ['name' => $this->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasChoosableSettings(): bool
    {
        return ! $this->isNative && $this->driver::settingsNote()->isEmpty();
    }
}
