<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\JournalWork;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Http\Support\CheckOutputWriter;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * The check runs of plugins as work that waits in the line of processes.
 */
final readonly class CheckWork implements JournalWork
{
    public function __construct(
        private Dispatcher $jobs,
        private CheckOutputWriter $output,
        private AgentsApi $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFor(RecordReference $work): bool
    {
        return $work->isOf(PluginCheckRun::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(RecordReference $work): void
    {
        foreach (self::runOf($work) as $run) {
            $this->jobs->dispatch(new RunPluginCheck($run->plugin_id, $run->id));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(RecordReference $work): void
    {
        self::runOf($work)->ifDefined(static fn (PluginCheckRun $run) => $run->cancel());
    }

    /**
     * {@inheritDoc}
     *
     * Any user may, and of the agents only the one whose edits the run checks. A run that ended holds nobody back.
     */
    #[Override]
    public function isStoppableBy(RecordReference $work, Actor $actor): bool
    {
        $isUser = $this->agents->findMany(AgentFilters::forActors([$actor->actorId()]))->isEmpty();

        return $isUser || self::runOf($work)
            ->filter(static fn (PluginCheckRun $run): bool => ! $run->state->isEnded())
            ->filter(static fn (PluginCheckRun $run): bool => $run->actor_id !== $actor->actorId())
            ->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(RecordReference $work): Option
    {
        return self::runOf($work)->flatMap($this->output->outputOf(...));
    }

    /**
     * {@inheritDoc}
     *
     * A run that is no longer kept, as its plugin was deleted, counts as cancelled.
     */
    #[Override]
    public function exitCodeOf(RecordReference $work): Option
    {
        return self::runOf($work)
            ->map(static fn (PluginCheckRun $run): CheckRunState => $run->state)
            ->getOrElse(CheckRunState::Cancelled)
            ->exitCode();
    }

    /**
     * The run the work names; none when it is no longer kept.
     *
     * @param  RecordReference  $work
     * @return Option<PluginCheckRun>
     */
    private static function runOf(RecordReference $work): Option
    {
        return PluginCheckRun::queryUnder(Plugin::query())->whereKey($work->id)->option();
    }
}
