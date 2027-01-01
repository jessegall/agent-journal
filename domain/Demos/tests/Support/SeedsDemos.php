<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Jobs\RemoveDemoContainers;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;
use Domain\Projects\Tests\Support\SeedsProjects;
use Illuminate\Support\Facades\Bus;

/**
 * Seeds demos of a project of the signed-in actor.
 */
trait SeedsDemos
{
    use SeedsProjects;

    private function demoData(string $commit = 'b814c9e762952cfaab98b42da057897833155276', int $port = 8080): MakeDemoData
    {
        return MakeDemoData::from([
            'commit' => $commit,
            'name' => 'Weekend shop',
            'file' => 'Dockerfile',
            'service' => 'web',
            'port' => $port,
        ]);
    }

    private function demo(): DemoResource
    {
        Bus::fake([StartDemoRun::class, RemoveDemoContainers::class]);

        $projectId = $this->project()->id;

        return $this->dispatch(new CreateDemoCommand($projectId, $this->demoData()));
    }

    private function kept(DemoResource $demo): Demo
    {
        return Demo::query()->findOrFail($demo->id);
    }
}
