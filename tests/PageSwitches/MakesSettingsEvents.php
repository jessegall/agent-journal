<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Commands\ResumeHealthAlert\ResumeHealthAlertCommand;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Updates\Commands\NotifyUpdateChange\NotifyUpdateChangeCommand;
use App\Engine\Updates\Commands\RequestDockerMemory\RequestDockerMemoryCommand;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Data\SecretValueData;
use Generator;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\Drivers\SeenDocker;

/**
 * Makes what happens on the pages of the settings happen, such as a secret, a measure or an update.
 */
trait MakesSettingsEvents
{
    /**
     * A secret that gets another value, and another that is deleted.
     *
     * @return Generator<int, string>
     */
    private function secretEvents(PageEvent $event): Generator
    {
        $this->made++;

        $secretId = $event->idOf('secret')->getOrCall($this->secret(...));

        yield 'a secret is made';

        $this->dispatch(new ReplaceSecretCommand($secretId, SecretValueData::new('other words')));

        yield 'a secret gets another value';

        $this->made++;

        $this->dispatch(new DeleteSecretCommand($this->secret()));

        yield 'another secret is deleted';
    }

    /**
     * A measure that is measured again, warns, is ignored and watched again.
     *
     * @return Generator<int, string>
     */
    private function healthMeasureEvents(PageEvent $event): Generator
    {
        $measure = $event->idOf('measure')
            ->map(HealthMeasure::from(...))
            ->getOrElse(HealthMeasure::Memory);

        // Each reading is ahead of the one before, so the page shows it.
        $this->travel(2)->hours();
        $this->measure($measure, 80);
        $this->travel(-2)->hours();

        yield 'a measure is measured';

        $this->travel(3)->hours();
        $alert = $this->showAlert($measure);
        $this->travel(-3)->hours();

        yield 'a measure warns';

        $this->dispatch(new IgnoreHealthAlertCommand($alert->id));

        yield 'a warning is ignored';

        $this->dispatch(new ResumeHealthAlertCommand($alert->id));

        yield 'a warning is watched again';
    }

    /**
     * A warning, an error and an exception that are logged.
     *
     * @return Generator<int, string>
     */
    private function systemLogEvents(): Generator
    {
        $this->loggedWarning("slow {$this->made}");

        yield 'a warning is logged';

        $this->loggedError("broken again {$this->made}");

        yield 'an error is logged';

        $this->loggedException(new RuntimeException('It fell over.'));

        yield 'an exception is logged';
    }

    /**
     * A setup that a user walks through, skips and starts again.
     *
     * @return Generator<int, string>
     */
    private function setupRunEvents(): Generator
    {
        $changes = [
            'a setup goes to the next step' => SetupRunChange::Step,
            'a setup is skipped' => SetupRunChange::Skip,
            'a setup starts again' => SetupRunChange::Restart,
        ];

        foreach ($changes as $happening => $change) {
            $this->dispatch(new RecordSetupProgressCommand('welcome', RecordSetupProgressData::new($change, 2)));

            yield $happening;
        }
    }

    /**
     * An update and more memory for Docker that are asked for.
     *
     * @return Generator<int, string>
     */
    private function updateEvents(): Generator
    {
        $this->dispatch(new RequestDockerMemoryCommand());

        yield 'more memory is asked for';

        $this->dispatch(new RequestUpdateCommand());

        yield 'an update is asked for';

        $this->endUpdate();

        yield 'an update is over';
    }

    /**
     * Takes away what an update leaves behind, as the updater does once it is done, so another can be asked for.
     */
    private function endUpdate(): void
    {
        $this->app->make(Filesystem::class)->cleanDirectory(config('journal.updates.folder'));

        $this->dispatch(new NotifyUpdateChangeCommand());
    }

    /**
     * Volumes that no project uses, which are found and deleted.
     *
     * @return Generator<int, string>
     */
    private function volumeEvents(): Generator
    {
        $data = RecordUnusedVolumesData::new([
            ['name' => "journal-old-{$this->made}", 'fault' => 'not-recorded', 'madeAt' => now()->toIso8601String()],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        yield 'an unused volume is found';

        $this->dispatch(new DeleteUnusedVolumesCommand());

        yield 'the unused volumes are deleted';
    }

    /**
     * A folder of an agent's own that is made and deleted.
     *
     * @return Generator<int, string>
     */
    private function scratchVolumeEvents(): Generator
    {
        $docker = new SeenDocker();
        $docker->output = "file\nagreed-digest\n12 notes.txt\n";

        $this->app->instance(DockerService::class, $docker);

        $agent = $this->agentOn($this->codexAccount("Scratch {$this->made}"));
        $volume = $this->dispatch(new ReserveScratchVolumeCommand($agent->actorId));

        yield 'an agent gets a folder of its own';

        $this->dispatch(new DeleteScratchVolumeCommand($volume->id, DeleteScratchVolumeData::new('agreed-digest')));

        yield 'a folder is deleted';
    }
}
