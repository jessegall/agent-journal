<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\LineTurn;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Brings each check run into the line of processes. A run of a linked folder joins it once a machine sent its files, so
 * that it holds no turn while no machine is connected.
 */
#[Scoped]
final readonly class CheckLine
{
    public function __construct(
        private ReceivedFileDisk $received,
        private DriverRunStore $runs,
        private JournalProcessSupervisor $processes,
        private UserActorType $users,
    ) {}

    /**
     * What gets a new run going: its process in the line, or the request for the files it reads.
     */
    public function stepFor(PluginCheckRun $run): CreateJournalProcessCommand|RunPluginCheck
    {
        if ($run->isWaitingForFolder() && ! $this->received->has($run->id)) {
            return new RunPluginCheck($run->plugin_id, $run->id);
        }

        return $this->processCommandOf($run);
    }

    /**
     * The command that puts the run in the line as a process.
     */
    public function processCommandOf(PluginCheckRun $run): CreateJournalProcessCommand
    {
        return new CreateJournalProcessCommand($this->processOf($run), $this->turnOf($run));
    }

    /**
     * What a queued run lacks to go on: its files, its process or the start of that process; none for one that waits for
     * its turn.
     *
     * @param  PluginCheckRun  $run
     * @return Option<CreateJournalProcessCommand|RunPluginCheck>
     */
    public function missingStepOf(PluginCheckRun $run): Option
    {
        $work = self::workOf($run);

        if ($this->processes->observationOf($work)->isEmpty()) {
            return Option::fromValue($this->stepFor($run));
        }

        if ($this->processes->isStartLost($work)) {
            return Option::fromValue(new RunPluginCheck($run->plugin_id, $run->id));
        }

        return new None();
    }

    /**
     * The run as the work of a process.
     */
    public static function workOf(PluginCheckRun $run): RecordReference
    {
        return RecordReference::to(PluginCheckRun::class, $run->id);
    }

    /**
     * The process of the run, named by its plugin and what it checks.
     */
    private function processOf(PluginCheckRun $run): CreateJournalProcessData
    {
        $manifest = PluginManifest::of($run->release->manifest);
        $command = trim("{$manifest->key} {$run->check_key}");

        return CreateJournalProcessData::new(
            self::workOf($run),
            $run->actor_id,
            $manifest->name.' · '.$run->reach->label(),
            $command,
            $this->subjectOf($run),
        );
    }

    /**
     * The turn of a run in the line: a person's for one they started by hand.
     */
    private function turnOf(PluginCheckRun $run): LineTurn
    {
        if ($run->trigger->is(CheckTrigger::Manual) && $this->users->includesAnyOf([$run->actor_id])) {
            return LineTurn::Person;
        }

        return LineTurn::Agents;
    }

    /**
     * What the agent whose edits set the run off works on, so its chat shows the process; none for any other run.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    private function subjectOf(PluginCheckRun $run): Option
    {
        if ($run->trigger->isNot(CheckTrigger::Edits)) {
            return new None();
        }

        return $this->runs->findFirst(DriverRunFilters::byActors($run->actor_id))
            ->map(static fn (DriverRunContract $newest): string => $newest->subject);
    }
}
