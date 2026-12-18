<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Models;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;

#[Tests(ToolkitBuild::class)]
final class ToolkitBuildScopesTest extends EngineTestCase
{
    use RequestsToolkitBuilds;

    public function test_the_newest_build_of_each_set_of_toolkits_is_the_only_one_read(): void
    {
        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');
        $this->observeTarget('codex');

        $this->requestBuild(['search@1']);

        $this->travel(5)->minutes();

        $this->requestBuild(['search@1'], 'codex');
        $this->requestBuild(['python-toolkit@1']);

        $builds = $this->buildsOf(['search@1']);
        $other = $this->buildsOf(['python-toolkit@1'])->sole();

        $digests = [
            $builds->firstOrFail()->selection_digest,
            $other->selection_digest,
        ];

        $ids = ToolkitBuild::query()->forSelections($digests)->newestPerSelection()->pluck('id')->all();

        $this->assertCount(2, $builds);
        $this->assertEqualsCanonicalizing([$builds->sortBy('created_at')->last()->id, $other->id], $ids);
    }
}
