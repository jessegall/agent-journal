<?php

declare(strict_types=1);

namespace Domain\Plugins\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Plugins\Commands\ScheduleAdvisoryCheck\ScheduleAdvisoryCheckCommand;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\ResultRecipients;
use Generator;
use Illuminate\Support\Str;
use Override;

/**
 * Waits for one check of a plugin an agent's edits made due in one folder, and adds its result to the agent's next
 * prompt or tool result without ever refusing a stop or a tool. Only the result of the current run counts, on the
 * checkout and grant it was planned on: edits while it is under way make it stale, and one new run follows.
 */
#[State(AgentActorType::class, 'plugins.check', uniqueBy: new Some(['pluginId', 'checkKey', 'projectId']))]
final class PluginCheckState extends ActorState
{
    public string $pluginId;

    public string $projectId;

    /**
     * The checkout the edits were made in; none for the linked folder.
     *
     * @var Option<string>
     */
    public Option $checkoutId;

    public string $checkKey;

    /**
     * The revision of the project's grant the check was planned on.
     */
    public int $grantRevision = 0;

    /**
     * Whether a native agent shares the checkout, so a result names it a shared checkout and nobody's edits.
     */
    public bool $isShared = false;

    /**
     * The run under way, chosen by this state when it scheduled it; none while none is.
     *
     * @var Option<string>
     */
    public Option $runId;

    /**
     * Whether the agent edited files the check reads since the run under way was scheduled.
     */
    public bool $isDue = false;

    /**
     * What the agent is to be told about the run that ended; none while nothing is.
     *
     * @var Option<string>
     */
    public Option $report;

    /**
     * The run the report is about; none while there is no report.
     *
     * @var Option<string>
     */
    public Option $reportedRunId;

    /**
     * Whether the agent was told, or the check can no longer give it anything.
     */
    public bool $isDone = false;

    public function __construct(private readonly ResultRecipients $recipients)
    {
        $this->checkoutId = new None();
        $this->runId = new None();
        $this->report = new None();
        $this->reportedRunId = new None();
    }

    /**
     * Makes the run under way stale, so its result is not told and one new run follows; a result not told yet is
     * dropped for the same reason.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            if (! $this->isPlannedAs($incoming)) {
                $this->runId = new None();
            }

            $this->checkoutId = $incoming->checkoutId;
            $this->grantRevision = $incoming->grantRevision;
            $this->isShared = $this->isShared || $incoming->isShared;
        }

        $this->isDue = true;
        $this->report = new None();
        $this->reportedRunId = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Lifecycle ]----------

    /**
     * Schedules the first run.
     *
     * @return Generator<mixed, ScheduleAdvisoryCheckCommand>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->schedule();
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the result with its prompt, or schedules the run its newer edits wait for.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery|ScheduleAdvisoryCheckCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->advise();
    }

    /**
     * Gives the agent the result after one of its own tools, or schedules the run its newer edits wait for.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery|ScheduleAdvisoryCheckCommand>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        yield from $this->advise();
    }

    // ----------[ Events ]----------

    /**
     * Takes the end of the current run on the checkout and grant it was planned on; any other run's end, an older one
     * that arrives late included, is history only. A run that went stale is followed by one new run.
     *
     * @param  PluginCheckEnded  $event
     * @return Generator<mixed, ScheduleAdvisoryCheckCommand>
     */
    #[ForActor('actorId')]
    public function onPluginCheckEnded(PluginCheckEnded $event): Generator
    {
        if (! $this->isCurrent($event)) {
            return;
        }

        $this->runId = new None();

        if ($this->isDue) {
            yield $this->schedule();

            return;
        }

        $report = $this->reportOf($event);

        $this->isDone = $event->state->is(CheckRunState::Cancelled);
        $this->report = Option::when(! $this->isDone, $report);
        $this->reportedRunId = Option::when(! $this->isDone, $event->runId);
    }

    /**
     * Ends the wait when the plugin is switched off or moved to another release for the project.
     *
     * @param  ProjectPluginSwitched  $event
     * @return iterable<never>
     */
    #[ForActor('checkingActorIds')]
    public function onProjectPluginSwitched(ProjectPluginSwitched $event): iterable
    {
        if ($event->state->is(ProjectPluginState::Off)) {
            $this->endFor($event->pluginId, $event->projectId);
        }

        return [];
    }

    /**
     * Ends the wait when the project's choice of the plugin changed, as its grant did.
     *
     * @param  ProjectPluginUpdated  $event
     * @return iterable<never>
     */
    #[ForActor('checkingActorIds')]
    public function onProjectPluginUpdated(ProjectPluginUpdated $event): iterable
    {
        $this->endFor($event->pluginId, $event->projectId);

        return [];
    }

    /**
     * Ends the wait when a release of the plugin is revoked; a check of a release still in use is planned again by the
     * next edit.
     *
     * @param  PluginReleaseRevoked  $event
     * @return iterable<never>
     */
    #[ForActor('checkingActorIds')]
    public function onPluginReleaseRevoked(PluginReleaseRevoked $event): iterable
    {
        $this->endFor($event->pluginId, $this->projectId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Gives the result, or schedules the run newer edits wait for while none is under way.
     *
     * @return Generator<mixed, ContextLine|OnDelivery|ScheduleAdvisoryCheckCommand>
     */
    private function advise(): Generator
    {
        if ($this->isDue && $this->runId->isEmpty()) {
            yield $this->schedule();

            return;
        }

        foreach ($this->report as $report) {
            yield from $this->tell($report);
        }
    }

    /**
     * Gives the report while the agent may still read the run; for one that lost that access the wait ends without it.
     *
     * @param  string  $report
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function tell(string $report): Generator
    {
        $mayRead = $this->reportedRun()->filter($this->mayRead(...));

        if ($mayRead->isEmpty()) {
            $this->isDone = true;

            return;
        }

        yield new ContextLine($report);
        yield new OnDelivery($this->finish(...));
    }

    /**
     * The run the report is about; none once it or its plugin is gone.
     *
     * @return Option<PluginCheckRun>
     */
    private function reportedRun(): Option
    {
        return $this->reportedRunId->flatMap($this->runOfPlugin(...));
    }

    /**
     * Whether the agent may still read the run.
     */
    private function mayRead(PluginCheckRun $run): bool
    {
        return $this->recipients->mayRead($this->actorId, $run);
    }

    /**
     * The command that schedules a new run, with the id this state waits for.
     */
    private function schedule(): ScheduleAdvisoryCheckCommand
    {
        $runId = strtolower((string) Str::ulid());

        $this->runId = new Some($runId);
        $this->isDue = false;

        $data = ScheduleAdvisoryCheckData::new(
            $runId,
            $this->projectId,
            $this->checkKey,
            $this->grantRevision,
            $this->scope(),
            $this->checkoutId,
        );

        return new ScheduleAdvisoryCheckCommand($this->pluginId, $data);
    }

    /**
     * Ends the wait once the agent was told.
     *
     * @return iterable<never>
     */
    private function finish(): iterable
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Whether the other check is of the same checkout on the same grant; the end of a run on another one counts here no more.
     */
    private function isPlannedAs(self $other): bool
    {
        return $other->checkoutId->isSameAs($this->checkoutId) && $other->grantRevision === $this->grantRevision;
    }

    /**
     * Whether the run that ended is the current one, on the checkout and grant it was planned on.
     */
    private function isCurrent(PluginCheckEnded $event): bool
    {
        return $this->runId->isSameAs(new Some($event->runId))
            && $event->checkoutId->isSameAs($this->checkoutId)
            && $event->grantRevision === $this->grantRevision;
    }

    /**
     * Ends the wait when the plugin and project are this check's own.
     */
    private function endFor(string $pluginId, string $projectId): void
    {
        if ($this->isOf($pluginId, $projectId)) {
            $this->isDone = true;
        }
    }

    /**
     * Whether this check is one of the plugin in the project.
     */
    private function isOf(string $pluginId, string $projectId): bool
    {
        return $pluginId === $this->pluginId && $projectId === $this->projectId;
    }

    /**
     * What the agent is told about the run that ended.
     */
    private function reportOf(PluginCheckEnded $event): string
    {
        $checkout = $this->scope()->labelFor($this->checkoutId);

        return trans_choice('plugins.prompts.check_ended', $event->findings, [
            'check' => $this->checkKey,
            'outcome' => $event->state->value,
            'checkout' => $checkout,
            'run' => $event->runId,
            'plugin' => $this->pluginId,
        ]);
    }

    /**
     * Whose checkout the check reads: one the agent shares with native agents, or its own.
     */
    private function scope(): CheckoutScope
    {
        if ($this->isShared) {
            return CheckoutScope::Shared;
        }

        return CheckoutScope::Own;
    }

    /**
     * The run of the plugin with the id, when both are still there.
     *
     * @param  string  $runId
     * @return Option<PluginCheckRun>
     */
    private function runOfPlugin(string $runId): Option
    {
        return Plugin::findById($this->pluginId)->flatMap(self::runIn(?, $runId));
    }

    /**
     * The check run of the plugin with the id.
     *
     * @param  Plugin  $plugin
     * @param  string  $runId
     * @return Option<PluginCheckRun>
     */
    private static function runIn(Plugin $plugin, string $runId): Option
    {
        return $plugin->checkRuns()->whereKey($runId)->option();
    }
}
