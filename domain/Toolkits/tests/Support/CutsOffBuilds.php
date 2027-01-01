<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;

/**
 * Cuts builds off halfway, as a restart of their workers does.
 */
trait CutsOffBuilds
{
    use WorksToolkitAttempts;

    /**
     * The name of a connection the database never has.
     */
    private const string CLOSED_CONNECTION = '1@0';

    /**
     * Has a worker that is gone claim the build and resumes it, twice, so it stays interrupted.
     */
    protected function cutOffTwice(ToolkitBuild $build): void
    {
        foreach (['cut-1', 'cut-2'] as $secret) {
            $release = $this->app->make(InstalledCatalogueReader::class)->digest();
            $worker = new BuildWorker($secret, $release, new Some(self::CLOSED_CONNECTION));

            $this->dispatch(new ClaimToolkitBuildCommand($build->id, $build->refresh()->version, $worker));
            $this->dispatch(new ResumeToolkitBuildCommand($build->id));
        }
    }
}
