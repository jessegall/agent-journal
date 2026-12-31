<?php

declare(strict_types=1);

namespace Domain\Delegation\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\DeferredAction;
use Domain\Automation\Contracts\FillsInInput;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Jobs\RequestChildStart;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Arr;
use Override;

/**
 * Starts a child agent on the chosen parent's stack with the work saved in the automation.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class StartAgent implements DeferredAction, FillsInInput
{
    /**
     * The key a saved automation uses for this action.
     */
    public const string KEY = 'delegation.start_child';

    /**
     * The most recent agents and profiles offered by the form.
     */
    private const int CHOICE_LIMIT = 200;

    public function __construct(
        private CommandBus $commands,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ProfilesApi $profiles,
        private ActorResolver $actors,
        private CurrentActor $current,
        private AgentActorType $agentActors,
        private Factory $validators,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => __('delegation.automation.start'),
            'doneLabel' => __('delegation.automation.started'),
            'needsText' => false,
            'assigneeField' => 'parent',
            'icon' => Icon::Agents,
            'joints' => [
                'parent' => __('delegation.automation.by'),
                'profile' => __('delegation.automation.with'),
            ],
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatField(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[KeyedByName('the name of each input')]
    public function inputFields(): array
    {
        return [
            'parent' => true,
            'profile' => true,
            'role' => true,
            'work' => true,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fields(): array
    {
        $parents = [];
        $owner = $this->ownerOf($this->current->actor());
        $ownedFilters = AgentFilters::all()->ownedBy($owner)->listed()->undismissed()->limit(self::CHOICE_LIMIT);

        foreach ($this->agents->findMany($ownedFilters) as $agent) {
            $parents[] = CreationOptionData::from([
                'value' => $agent->actorId,
                'label' => $agent->name,
            ]);
        }

        $profiles = [];
        $offeredFilters = ProfileFilters::all()->limit(self::CHOICE_LIMIT);

        foreach ($this->profiles->findMany($offeredFilters) as $profile) {
            $profiles[] = CreationOptionData::from([
                'value' => $profile->id,
                'label' => $profile->name,
            ]);
        }

        return [
            CreationFieldData::choice('parent', __('delegation.automation.parent'), $parents),
            CreationFieldData::choice('profile', __('delegation.automation.profile'), $profiles),
            CreationFieldData::text('role', __('delegation.automation.role'), new None()),
            CreationFieldData::multiline('work', __('delegation.automation.work'), ''),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertTakes(array $input): void
    {
        StartAgentData::read($input, $this->validators);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choose(Actor $actor, RecordReference $place, array $input): array
    {
        $given = StartAgentData::read($input, $this->validators);
        $data = $given->under($this->actorIdOf($given->parent));

        $this->assertAvailable($data, $place, $actor);

        return $data->fields();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filledIn(Actor $actor, RecordReference $place, array $input): array
    {
        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox($place->id), new ActorIds());

        $filters = AgentFilters::forActors($members)
            ->ownedBy($this->ownerOf($actor))
            ->undismissed();

        $name = Option::fromArraysValue($input, 'profile')->map(mb_strtolower(...));
        $found = [];

        foreach ($this->agents->findFirst($filters) as $agent) {
            $found['parent'] = $agent->actorId;
        }

        foreach ($this->profiles->findMany(ProfileFilters::all()->limit(self::CHOICE_LIMIT)) as $profile) {
            if ($name->select(mb_strtolower($profile->name))->isDefined()) {
                $found['profile'] ??= $profile->id;
            }
        }

        return [...$found, ...Arr::except($input, 'profile')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(ActionData $action): string
    {
        return $action->inputOf('parent')->get();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function request(Execution $execution, int $version): RequestChildStart
    {
        $data = $this->checkedFor($execution);

        return new RequestChildStart($data->parent, $execution->home->id, $execution->runId, $version);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $data = $this->checkedFor($execution);
        $dispatch = $data->dispatchData($execution->runId);
        $child = $this->commands->dispatch(new DispatchAgentCommand($data->profile, $dispatch));
        $receipt = RecordReference::to(Inbox::class, $child->inboxId);

        return OutcomeData::completed($receipt);
    }

    /**
     * The id of the parent's actor, which is also found by the id of the agent.
     */
    private function actorIdOf(string $parentId): string
    {
        return $this->agents->findById($parentId)
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->getOrElse($parentId);
    }

    /**
     * The saved work while its parent and profile can still be used.
     */
    private function checkedFor(Execution $execution): StartAgentData
    {
        $data = StartAgentData::read($execution->action->input, $this->validators);
        $maker = $this->actors->actorOf($execution->makerId);

        $this->assertAvailable($data, $execution->home, $maker);

        return $data;
    }

    /**
     * Refuses a parent outside the maker's ownership or unable to write in the automation's home.
     */
    private function assertAvailable(StartAgentData $data, RecordReference $place, Actor $maker): void
    {
        if (! $place->isOf(Inbox::class)) {
            throw DelegationRefused::needsChat();
        }

        $owner = $this->ownerOf($maker);
        $agentsFilters = AgentFilters::forActors($data->parent)->undismissed();
        $parent = $this->agents->findFirst($agentsFilters);
        $agent = $parent->getOrThrow(DelegationRefused::parentUnavailable());
        $actor = $this->actors->actorOf($agent->actorId);
        $homeFilters = InboxFilters::writableBy($actor)->only($place->id);

        if ($agent->ownerActorId->select($owner)->isEmpty() || ! $this->inboxes->exists($homeFilters)) {
            throw DelegationRefused::parentUnavailable();
        }

        $this->profiles->findById($data->profile)->getOrThrow(DelegationRefused::profileUnavailable());
    }

    /**
     * The user who can choose agents for the maker.
     */
    private function ownerOf(Actor $maker): string
    {
        $id = $maker->actorId();

        if (! $this->agentActors->includes($maker)) {
            return $id;
        }

        $filters = AgentFilters::forActors($id)->undismissed();
        $agent = $this->agents->findFirst($filters);
        $reason = DelegationRefused::parentUnavailable();

        return $agent->getOrThrow($reason)->ownerActorId->getOrThrow($reason);
    }
}
