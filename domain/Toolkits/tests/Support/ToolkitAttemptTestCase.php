<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Models\ToolkitBuild;
use Override;
use Tests\Support\EngineTestCase;

/**
 * Tests what a worker reports on a build of the search tools that waits for one.
 */
abstract class ToolkitAttemptTestCase extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    protected ToolkitBuild $build;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');

        $this->requestBuild(['search@1']);

        $this->build = $this->buildsOf(['search@1'])->sole();
    }
}
