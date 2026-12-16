<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Jobs\RefreshToolkitCatalog;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[Tests(RefreshToolkitCatalog::class)]
final class RefreshToolkitCatalogTest extends EngineTestCase
{
    use UsesTestCatalogs;

    public function test_a_fresh_install_holds_search_and_python_after_one_run_and_the_next_minute_skips(): void
    {
        $this->app->call([new RefreshToolkitCatalog(), 'handle']);

        $this->assertSame('search', $this->entryWithKey('search')->key);
        $this->assertSame('python-toolkit', $this->entryWithKey('python-toolkit')->key);

        $this->recordEvents();

        $this->app->call([new RefreshToolkitCatalog(), 'handle']);

        $this->assertNotRaised(ToolkitEntryEvent::class);
    }

    public function test_a_new_release_is_imported_on_the_next_run(): void
    {
        $this->installCatalog('first');

        $this->app->call([new RefreshToolkitCatalog(), 'handle']);

        $this->installCatalog('second');

        $this->app->call([new RefreshToolkitCatalog(), 'handle']);

        $this->assertSame(2, $this->entryWithKey('demo')->version);
    }
}
