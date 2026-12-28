<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An agent that edits files in a project's checkout, driven through its stack: the files its run changed, the end of
 * the checks they started, and what its stack answers after a tool, with a prompt or as it wants to stop.
 */
trait DrivesEditingAgent
{
    private Actor $agent;

    /**
     * The native agent that changed each path the agent's run changed so far, by the path; none for the agent itself.
     *
     * @var array<string, Option<string>>
     */
    private array $choiceWithSettings = [];

    /**
     * The project the agent works in now.
     */
    private string $workingProjectId = '';

    /**
     * The checkout the agent works in now; none in the folder the project is linked to.
     *
     * @var Option<string>
     */
    private Option $workingCheckoutId;

    /**
     * Lets the agent work in the project's checkout, or in its linked folder without one, its run changing the paths
     * the test records; it can move later.
     *
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId
     */
    private function workIn(string $projectId, Option $checkoutId): void
    {
        $this->moveTo($projectId, $checkoutId);

        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturnCallback(fn (): Option => new Some($this->workingProjectId));
        $working->method('checkoutOf')->willReturnCallback(fn (): Option => $this->workingCheckoutId);
        $working->method('isInLinkedFolder')->willReturnCallback(fn (): bool => $this->workingCheckoutId->isEmpty());

        $this->app->instance(WorkingProjectReader::class, $working);

        $runs = $this->createStub(DriverRunStore::class);

        $runs->method('fileChangesOf')->willReturnCallback($this->recordedChanges(...));
        $runs->method('changedPathsOf')->willReturnCallback($this->changedPathsOf(...));
        $runs->method('findFirst')->willReturn(new None());

        $this->app->instance(DriverRunStore::class, $runs);
    }

    /**
     * The agent goes on in another project's checkout.
     *
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId
     */
    private function moveTo(string $projectId, Option $checkoutId): void
    {
        $this->workingProjectId = $projectId;
        $this->workingCheckoutId = $checkoutId;
    }

    /**
     * The agent's run changes the path, and its watcher records it.
     */
    private function edit(string $path): void
    {
        $this->record($path, new None());
    }

    /**
     * A native agent of the agent's run changes the path in the checkout they share, and the watcher records it.
     */
    private function editByNativeAgent(string $path): void
    {
        $this->record($path, new Some('native-child'));
    }

    /**
     * The watcher records that the path changed, by the native agent when there is one.
     *
     * @param  Option<string>  $nativeKey
     */
    private function record(string $path, Option $nativeKey): void
    {
        $this->choiceWithSettings[$path] = $nativeKey;

        $event = new FileChangesRecorded(
            'run',
            $this->agent->actorId(),
            'inbox:chat',
            $this->agent->actorId(),
            paths: [$path],
            isByNativeAgent: $nativeKey->isDefined(),
        );

        $this->tellAgent($event);
    }

    /**
     * The run of the check ends with the findings, as its worker tells the agent's stack.
     */
    private function endRun(PluginCheckRun $run, CheckRunState $state, int $findings): void
    {
        $event = new PluginCheckEnded(
            $run->plugin_id,
            $run->id,
            $run->actor_id,
            $run->grant_revision,
            $state,
            $findings,
            $run->checkout_id,
            new Some('sha256:snapshot'),
        );

        $this->tellAgent($event);
    }

    /**
     * Passes the event on to the agent's stack in the agent's name, as the journal does.
     */
    private function tellAgent(BusMessage $event): void
    {
        $command = new ListenEventCommand($this->agent->actorId(), $event);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch($command));
    }

    /**
     * The runs the agent's edits scheduled, the oldest first.
     *
     * @return Collection<int, PluginCheckRun>
     */
    private function scheduledRuns(string $pluginId): Collection
    {
        return Plugin::query()->findOrFail($pluginId)->checkRuns()
            ->where('trigger', CheckTrigger::Edits)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * What the agent's stack answers after one of its tools.
     */
    private function afterTool(): HookResponse
    {
        $call = new HookCall('PostToolUse', [], ToolType::Write, ['src/Task.php'], toolName: new Some('Edit'));

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the agent's stack answers as it wants to stop.
     */
    private function stop(): HookResponse
    {
        $call = new HookCall('Stop', [], ToolType::Other);

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the run of the subject changed: each path the test recorded.
     *
     * @return list<DriverRunFileChangeResource>
     */
    private function recordedChanges(): array
    {
        $paths = array_map(strval(...), array_keys($this->choiceWithSettings));

        return array_values(array_map(self::changeOf(...), $paths, $this->choiceWithSettings));
    }

    /**
     * The paths the agent changed, or none for the runs of another actor.
     *
     * @param  DriverRunFilters  $runs
     * @return list<string>
     */
    private function changedPathsOf(DriverRunFilters $runs): array
    {
        $values = $runs->applyTo(DriverRun::query())->getBindings();

        if (! in_array($this->agent->actorId(), $values, true)) {
            return [];
        }

        return array_map(strval(...), array_keys($this->choiceWithSettings));
    }

    /**
     * A recorded change of the path by the run, made by the native agent when there is one.
     *
     * @param  Option<string>  $nativeKey
     */
    private static function changeOf(string $path, Option $nativeKey): DriverRunFileChangeResource
    {
        return new DriverRunFileChangeResource(
            id: (string) Str::ulid(),
            driverRunId: 'run',
            path: $path,
            movedFrom: new None(),
            type: FileChangeType::Update,
            added: 1,
            removed: 0,
            entries: [],
            nativeKey: $nativeKey,
            createdAt: Carbon::now(),
            updatedAt: Carbon::now(),
            root: new None(),
        );
    }
}
