<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectAgentSource;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageLock;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use WeakMap;

/**
 * Reads which agents that can still work do so in a project, each with its folder, its branch and whether it edits
 * files now. Several parts
 * of a page show them, so they are read once in a request.
 */
#[Scoped]
final class WorkingAgentReader
{
    /**
     * The agents read for each request, by the project's id.
     *
     * @var WeakMap<Request, Collection<string, list<WorkingAgent>>>
     */
    private WeakMap $read;

    public function __construct(
        private readonly ActorNameReader $names,
        private readonly Journal $journal,
        private readonly Container $container,
        private readonly AgentsApi $agents,
    ) {
        $this->read = new WeakMap();
    }

    /**
     * The agents with a folder of the project on this server, then those that work in the linked folder, then those
     * only another domain has a record of.
     *
     * @param  Project  $project
     * @return list<WorkingAgent>
     */
    public function agentsOf(Project $project): array
    {
        $request = $this->container->make(Request::class);

        $this->read[$request] ??= new Collection();

        return $this->read[$request]->getOrPut($project->id, fn (): array => $this->readAgentsOf($project));
    }

    /**
     * Works out who works in the project now.
     *
     * @param  Project  $project
     * @return list<WorkingAgent>
     */
    private function readAgentsOf(Project $project): array
    {
        $checkouts = $project->checkouts()->notEnded()->inPartsById()->values()->all();
        $folderAgentIds = $project->folderAgentActorIds();
        $names = $this->names->namesOf([...array_map(self::actorIdOf(...), $checkouts), ...$folderAgentIds]);
        $writerIds = StorageLock::queryUnder(Project::query()->whereKey($project->id))->pluck('actor_id')->all();
        $unknown = __('projects.agents_reader_extension.unknown_agent');
        $agents = [];

        foreach ($checkouts as $checkout) {
            $isWriting = in_array($checkout->actor_id, $writerIds, true);

            $agents[] = self::agentIn($checkout, $names[$checkout->actor_id] ?? $unknown, $isWriting);
        }

        foreach ($folderAgentIds as $actorId) {
            $name = $names[$actorId] ?? $unknown;

            $agents[] = new WorkingAgent($actorId, $name, __('projects.choices.local_start_label'));
        }

        return $this->ableToWork([...$agents, ...$this->agentsElsewhereIn($project, array_column($agents, 'actorId'))]);
    }

    /**
     * The agents without those that can work no more.
     *
     * @param  list<WorkingAgent>  $agents
     * @return list<WorkingAgent>
     */
    private function ableToWork(array $agents): array
    {
        $filters = AgentFilters::forActors(array_column($agents, 'actorId'))->spent();
        $spentIds = $this->agents->findMany($filters, new ActorIds());

        return new Collection($agents)
            ->reject(static fn (WorkingAgent $agent): bool => in_array($agent->actorId, $spentIds, true))
            ->values()
            ->all();
    }

    /**
     * The event groups of other domains that change which agents work in a project or what they do.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        $groups = [];

        foreach ($this->sources() as $source) {
            array_push($groups, ...$source->reloadSignals());
        }

        return $groups;
    }

    /**
     * The broadcasts of the project and the locks on its folders, and of the turns of the agents that work in it.
     *
     * @param  Project  $project
     * @return list<string>
     */
    public function reloadEvents(Project $project): array
    {
        $actors = array_map(
            static fn (WorkingAgent $agent): RecordReference => RecordReference::toActor($agent->actorId),
            $this->agentsOf($project),
        );

        $place = RecordReference::to(Project::class, $project->id);

        return [
            ...DataResolver::broadcastNamesAt([ProjectEvent::class, StorageLockEvent::class], [$place]),
            ...DataResolver::broadcastNamesAt([DriverRunShownEvent::class], $actors),
        ];
    }

    /**
     * The agents of the project that the domains with agents of their own know, without the actors listed already.
     *
     * @param  Project  $project
     * @param  list<string>  $listedActorIds
     * @return list<WorkingAgent>
     */
    private function agentsElsewhereIn(Project $project, array $listedActorIds): array
    {
        $agents = [];

        foreach ($this->sources() as $source) {
            array_push($agents, ...$source->agentsIn($project->id));
        }

        return array_values(array_filter(
            $agents,
            static fn (WorkingAgent $agent): bool => ! in_array($agent->actorId, $listedActorIds, true),
        ));
    }

    /**
     * The domains with agents of their own.
     *
     * @return list<ProjectAgentSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ProjectAgentSource::class)->make();
    }

    /**
     * The agent of the checkout, with its folder, its branch and Review for the files it changed.
     */
    private static function agentIn(ProjectCheckout $checkout, string $name, bool $isWriting): WorkingAgent
    {
        $review = PageActionData::dialog(
            __('projects.checkout_changes_dialog.review'),
            DialogReferenceData::forRecord(CheckoutChangesDialog::class, $checkout->id),
        );

        $state = self::stateOf($checkout, $isWriting);

        return new WorkingAgent(
            $checkout->actor_id,
            $name,
            self::placeOf($checkout),
            $isWriting,
            $state,
            new Some($review),
        );
    }

    /**
     * What the folder of the checkout is, with its branch when it has one of its own.
     */
    private static function placeOf(ProjectCheckout $checkout): string
    {
        foreach ($checkout->branch as $branch) {
            return "{$checkout->mode->label()} {$branch}";
        }

        return $checkout->mode->label();
    }

    /**
     * Whether a ready checkout is written in now, else its status.
     *
     * @param  ProjectCheckout  $checkout
     * @param  bool  $isWriting
     * @return Option<ReaderStateData>  none for a ready folder nobody writes in
     */
    private static function stateOf(ProjectCheckout $checkout, bool $isWriting): Option
    {
        if ($checkout->status->is(ProjectCheckoutStatus::Failed)) {
            return new Some(ReaderStateData::of($checkout->status->label(), StateTone::Danger));
        }

        if ($checkout->status->isNot(ProjectCheckoutStatus::Ready)) {
            return new Some(ReaderStateData::of($checkout->status->label(), StateTone::Busy));
        }

        if ($isWriting) {
            return new Some(ReaderStateData::of(__('projects.agents_reader_extension.writing'), StateTone::Busy));
        }

        return new None();
    }

    /**
     * The actor the checkout belongs to.
     */
    private static function actorIdOf(ProjectCheckout $checkout): string
    {
        return $checkout->actor_id;
    }
}
