<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunPluginCheck::class)]
final class RunPluginCheckTest extends EngineTestCase
{
    use RunsPluginChecks;
    use SeedsImportedReleases;

    public function test_a_plugin_with_an_image_of_its_own_checks_the_copy_in_it_and_keeps_what_it_found(): void
    {
        $image = 'ghcr.io/someone/checker@sha256:'.str_repeat('a1', 32);

        $this->prepareProject(self::CAPTURED);
        $this->useImportFolders();
        $this->beforeApplicationDestroyed($this->forgetImportedReleases(...));

        $release = $this->stagedImport('1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => [
                'image' => $image,
                'command' => ['check', '{project}'],
            ],
        ]);

        $pluginId = $this->switchOn($release);

        $report = [
            'version' => 1,
            'checker' => '1.0.0',
            'revision' => 'abc',
            'complete' => true,
            'rules' => [
                'checked' => ['long-word'],
                'skipped' => [],
            ],
            'files' => [
                'checked' => ['a.php'],
                'unchecked' => [],
            ],
            'findings' => [[
                'rule' => 'long-word',
                'path' => 'a.php',
                'line' => 3,
                'text' => 'Too long',
            ]],
        ];

        $docker = new SeenDocker();

        // The two between them make the volumes the scan writes in its user's.
        $docker->containerOutputs = [self::CAPTURED, '', '', (string) json_encode($report)];

        $this->app->instance(DockerService::class, $docker);

        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame([$image], $docker->fetchedImages);
        $this->assertSame(CheckRunState::Findings, $ended->state);
        $this->assertSame('long-word', $ended->findings()->sole()->rule);
    }

    public function test_a_check_that_says_how_far_it_is_while_it_runs_goes_on(): void
    {
        $this->prepareProject(self::CAPTURED);
        $this->useImportFolders();
        $this->beforeApplicationDestroyed($this->forgetImportedReleases(...));

        $release = $this->stagedImport('1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => [
                'image' => 'ghcr.io/someone/checker@sha256:'.str_repeat('a1', 32),
                'command' => ['check', '{project}'],
            ],
        ]);

        $pluginId = $this->switchOn($release);
        $wentOn = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$wentOn): ContainerResult {
                foreach ($container->goesOn as $goesOn) {
                    $wentOn[] = $goesOn("Scanned 50%\n");
                }

                return new ContainerResult(new Some(0), self::CAPTURED);
            },
        );

        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->assertSame([true], $wentOn);
    }
}
