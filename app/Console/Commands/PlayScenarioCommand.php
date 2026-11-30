<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\OwnerCommands;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Models\Access\User;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Support\Recordings\Exceptions\HostProtocolDrifted;
use App\Support\Recordings\Exceptions\RecordedEnvironmentRefused;
use App\Support\Recordings\Exceptions\RecordingBreaksProtocol;
use App\Support\Recordings\Exceptions\RecordingLeaks;
use App\Support\Recordings\Exceptions\RecordingOutsideContainer;
use App\Support\Recordings\Exceptions\RecordingSwitchedOff;
use App\Support\Recordings\Exceptions\RecordingUnfinished;
use App\Support\Recordings\RecordingDrafts;
use App\Support\Recordings\RecordingFinisher;
use App\Support\Recordings\Recordings;
use App\Support\Recordings\Scenarios\Exceptions\ScenarioInvalid;
use App\Support\Recordings\Scenarios\Exceptions\ScenarioStuck;
use App\Support\Recordings\Scenarios\Scenario;
use App\Support\Recordings\Scenarios\ScenarioPause;
use App\Support\Recordings\Scenarios\ScenarioPlayer;
use App\Support\Recordings\Scenarios\ScenarioRun;
use App\Values\FilePath;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;
use Throwable;

/**
 * Plays a scenario on this journal as the owner while recording is on, and writes its recording: the scenario is
 * refused whole before any step when it is invalid, a fact not reached in time keeps the drafts to read, and every
 * refusal of the finisher keeps the earlier recording.
 */
final class PlayScenarioCommand extends Command
{
    /**
     * Where the last failed play says why, for whoever runs the record script.
     */
    public const string LAST_FAILURE = 'storage/recordings/last-failure.txt';

    /**
     * The profile an agent the scenario makes works under: a worker, as the scenarios' agents write code.
     */
    private const string AGENT_PROFILE = 'journal-worker';

    protected $signature = 'recordings:play
        {scenario : The scenario as driver/name, its file under resources/recordings/scenarios}
        {--owner= : The owner the steps run as, by email}
        {--machine-value=* : A value of the recording machine to fake, such as its home folder or its user name}';

    protected $description = 'Play a scenario on this journal and write its recording';

    public function handle(
        RecordingDrafts $drafts,
        ScenarioPlayer $player,
        RecordingFinisher $finisher,
        Files $files,
        OwnerCommands $commands,
        #[Config('journal.agents.agent_image')]
        string $agentImage,
    ): int {
        $name = (string) $this->argument('scenario');
        $failureFile = FilePath::in(Place::Project, self::LAST_FAILURE);
        $run = null;

        try {
            if (! $drafts->isOn()) {
                throw RecordingSwitchedOff::forScenario($name);
            }

            $file = $files->read(FilePath::in(Place::Project, Recordings::SCENARIOS."/{$name}.json"));
            $scenario = Scenario::read($name, $file);
            $owner = User::findWithEmail((string) $this->option('owner'));
            $run = new ScenarioRun($scenario, $owner, $this->agentsOf($scenario, $commands), $agentImage);

            $drafts->openRun($scenario);

            $player->play(
                $run,
                fn (ScenarioPause $pause) => $this->askUser($pause),
                fn (string $line) => $this->line($line),
            );

            $drafts->closeRun();
            $folder = $finisher->finish($drafts->run(), $this->machineValues());
            $drafts->clear();
        } catch (RecordingSwitchedOff|ScenarioInvalid|ScenarioStuck|RecordingUnfinished|RecordedEnvironmentRefused
            |RecordingOutsideContainer|RecordingBreaksProtocol|RecordingLeaks|HostProtocolDrifted $refused) {
                $this->stopAgentsOf($run, $commands);
                $files->write($failureFile, $refused->getMessage()."\n");
                $this->error($refused->getMessage());

                return self::FAILURE;
            } catch (Throwable $failed) {
                // Any other failure ends the play at once: no agent of it keeps running and no half run is kept.
                $this->stopAgentsOf($run, $commands);
                $drafts->clear();
                $why = $this->failureLine($name, $run, $failed);
                $files->write($failureFile, "{$why}\n");
                $this->error($why);

                return self::FAILURE;
            }

        $this->info("Recorded {$name} into {$folder->relative}.");

        return self::SUCCESS;
    }

    /**
     * The one line that says why a play failed: the scenario, the step it was on and what was thrown there.
     */
    private function failureLine(string $name, ScenarioRun|null $run, Throwable $failed): string
    {
        $step = $run === null ? 'before its first step' : 'at step '.($run->stepIndex() + 1);

        return "The scenario {$name} failed {$step}: ".$failed::class.": {$failed->getMessage()}";
    }

    /**
     * Each agent the scenario makes before its first step, by its name, as this journal holds it.
     *
     * @return array<string, string>
     */
    private function agentsOf(Scenario $scenario, OwnerCommands $commands): array
    {
        $names = $scenario->agentsMadeBeforePlay();

        if ($names === []) {
            return [];
        }

        $play = CarbonImmutable::now()->format('His');
        $agents = [];

        // Each play makes its own agents, so nothing an earlier play left running can hold this one up.
        $project = Project::findLocal()->id;
        $workspace = Environment::findDefaultOf($project)->installation_workspace;

        foreach ($names as $name) {
            $made = $commands->run(
                new CreateAgentCommand("{$name} {$play}", self::AGENT_PROFILE, $workspace),
            );

            $agents[$name] = $made->id;
        }

        return $agents;
    }

    /**
     * Stops every session the failed play left running, so the next play starts its agents free.
     */
    private function stopAgentsOf(ScenarioRun|null $run, OwnerCommands $commands): void
    {
        if ($run === null) {
            return;
        }

        foreach ($run->runningAgents() as $agent) {
            $session = (string) $agent->current_session_id;

            // A session still starting has nothing to stop yet; its start is cancelled instead.
            try {
                $commands->run(new StopAgentCommand($agent->id, $session, "scenario-cleanup-{$session}"));
            } catch (CommandRefusal) {
                $commands->run(new CancelSessionStartCommand($agent->id, $session, "scenario-cancel-{$session}"));
            }
        }
    }

    private function askUser(ScenarioPause $pause): string
    {
        $this->line($pause->text);

        if ($pause->signIn !== null) {
            $this->line("Sign in at {$pause->signIn->address}");
        }

        if ($pause->signIn?->code !== null) {
            $this->line("Enter the code {$pause->signIn->code}");
        }

        return (string) $this->ask('Type the code the page shows, or press Enter', '');
    }

    /**
     * The recording machine's own values the script passes, each one to fake in the recording.
     *
     * @return list<string>
     */
    private function machineValues(): array
    {
        return array_values(array_filter(array_map(strval(...), (array) $this->option('machine-value'))));
    }
}
