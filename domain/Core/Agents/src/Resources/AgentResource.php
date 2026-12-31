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
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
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
     * @param  Option<string>  $stoppedWithActorId
     * @param  int  $number
     * @param  string  $name
     * @param  class-string<Driver>  $driver
     * @param  DriverModel  $model
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  DriverEffort  $effort
     * @param  Option<AgentStartType>  $startType
     * @param  Option<string>  $originSubject
     * @param  Option<string>  $nativeKey
     * @param  Option<string>  $branch  the Git branch it works on; none outside Git
     * @param  Option<string>  $role  what it is there for, such as Code reviewer
     * @param  bool  $isDismissed
     * @param  int  $compactWindow  how many tokens its context holds before it is compacted; 0 leaves it to the driver
     * @param  Option<UsedChoiceData>  $usedChoice  what its last turn ran on; none for an agent that had none yet
     * @param  Option<CopyLagData>  $copyLag  how far its own copy lies behind the branch it was made from
     * @param  Option<int>  $usedCompactWindow  the window its driver last reported; none when it never did
     * @param  bool  $isChoiceByHand
     * @param  bool  $takesNewTasks
     * @param  bool  $startsAgents
     * @param  bool  $answersChildQuestions
     * @param  Option<string>  $reportedModel  the model its driver last said it works on
     * @param  bool  $hearsJournalErrors
     * @param  bool  $isNewsUntaken
     * @param  Option<UsedChoiceData>  $nextChoice  what it goes on with once its program starts again
     * @param  Option<UsedChoiceData>  $previousChoice  what it had before its last change, until a turn ran
     * @param  array<string, string>  $stoppedProcesses
     * @param  Option<AgentAssignmentResource>  $assignment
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
        public readonly Option $stoppedWithActorId,
        public readonly int $number,
        public readonly string $name,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        public readonly DriverModel $model,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly DriverEffort $effort,
        public readonly Option $startType,
        public readonly Option $originSubject,
        public readonly Option $nativeKey,
        public readonly Option $branch,
        public readonly Option $role,
        public readonly bool $isDismissed,
        public readonly int $compactWindow,
        #[Hidden]
        public readonly Option $usedChoice,
        #[Hidden]
        public readonly Option $copyLag,
        #[Hidden]
        public readonly Option $usedCompactWindow,
        public readonly bool $isChoiceByHand,
        public readonly bool $takesNewTasks,
        public readonly bool $startsAgents,
        public readonly bool $answersChildQuestions,
        #[Hidden]
        public readonly Option $reportedModel,
        public readonly bool $hearsJournalErrors,
        #[Hidden]
        public readonly bool $isNewsUntaken,
        #[Hidden]
        public readonly Option $nextChoice,
        #[Hidden]
        public readonly Option $previousChoice,
        public readonly array $stoppedProcesses,
        #[RelatedResourceOf(AgentAssignment::class)]
        public readonly Option $assignment,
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
     * {@inheritDoc}
     */
    #[Override]
    public function modelLabel(): string
    {
        $provider = $this->driver::provider();
        $models = new $provider()->models();

        return $this->reportedModel->flatMap($models->reportedLabelOf(...))->getOrElse($this->model->label());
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commitsBehind(): Option
    {
        return $this->copyLag
            ->filter(static fn (CopyLagData $lag): bool => $lag->isBehind())
            ->map(static fn (CopyLagData $lag): int => $lag->commits);
    }
}
