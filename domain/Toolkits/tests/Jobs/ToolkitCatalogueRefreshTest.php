<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Jobs\ToolkitCatalogueRefresh;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitCatalogueRefresh::class)]
final class ToolkitCatalogueRefreshTest extends EngineTestCase
{
    use UsesTestCatalogues;

    public function test_a_fresh_install_holds_search_and_python_after_one_run_and_the_next_minute_skips(): void
    {
        $this->app->call([new ToolkitCatalogueRefresh(), 'handle']);

        $this->assertSame('search', $this->entryWithKey('search')->key);
        $this->assertSame('python-toolkit', $this->entryWithKey('python-toolkit')->key);

        $this->recordEvents();

        $this->app->call([new ToolkitCatalogueRefresh(), 'handle']);

        $this->assertNotRaised(ToolkitEntryEvent::class);
    }

    public function test_a_new_release_is_imported_on_the_next_run(): void
    {
        $this->installCatalogue('first');

        $this->app->call([new ToolkitCatalogueRefresh(), 'handle']);

        $this->installCatalogue('second');

        $this->app->call([new ToolkitCatalogueRefresh(), 'handle']);

        $this->assertSame(2, $this->entryWithKey('demo')->version);
    }
}
