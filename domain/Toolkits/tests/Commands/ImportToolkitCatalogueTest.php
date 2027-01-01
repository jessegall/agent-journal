<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Catalogue\ToolkitResolver;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Events\ToolkitEntryCreated;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImportToolkitCatalogueCommand::class)]
final class ImportToolkitCatalogueTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_release_ships_its_kits_as_shipped_entries(): void
    {
        $this->recordEvents();

        $this->dispatch(new ImportToolkitCatalogueCommand());

        $search = $this->entryWithKey('search');
        $python = $this->entryWithKey('python');

        $this->assertTrue($search->origin->is(EntryOrigin::Shipped));
        $this->assertSame(['rg@1', 'fd@1'], $this->pinsOf($search, 1));
        $this->assertSame(['search-tools', 'fd', 'rg', 'search'], $search->findLatestRevision()->get()->reachable_keys);
        $this->assertInstanceOf(ToolDefinitionData::class, $python->definition->typed());
        $this->assertSame(['pip@1', 'python@1'], $this->sortedPins('python-toolkit'));
        $this->assertSame(['javascript@1', 'web-basics@1'], $this->sortedPins('web-development'));
        $this->assertSame(26, ToolkitEntry::query()->shipped()->forType(EntryType::Toolkit)->count());
        $this->assertRaisedTimes(ToolkitEntryCreated::class, 90);
    }

    public function test_the_browser_toolkit_installs_a_fixed_playwright_with_its_headless_chromium(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $reference = EntryReferenceData::from([
            'key' => 'browser-toolkit',
            'version' => 1,
        ]);

        $source = $this->app->make(CatalogueEntrySource::class);
        $manifest = $this->app->make(ToolkitResolver::class)->resolve([$reference], $source->entries(...));
        $step = $this->entryWithKey('browser')->frozen();
        $lines = $step->stepLines();

        $this->assertSame(['browser'], $manifest->stepKeys);
        $this->assertTrue($step->runsLines());
        $this->assertStringContainsString('npm install --global playwright@1.66.1 ', $lines);
        $this->assertStringContainsString('playwright install --with-deps --only-shell chromium ', $lines);
        $this->assertStringContainsString('ENV PLAYWRIGHT_BROWSERS_PATH=/opt/playwright', $lines);
    }

    public function test_web_development_holds_each_tool_of_web_basics_and_node_once(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $reference = EntryReferenceData::from([
            'key' => 'web-development',
            'version' => 1,
        ]);

        $source = $this->app->make(CatalogueEntrySource::class);
        $manifest = $this->app->make(ToolkitResolver::class)->resolve([$reference], $source->entries(...));
        $keys = $manifest->keys();

        sort($keys);

        $this->assertSame([
            'agent-base',
            'curl',
            'git',
            'javascript',
            'jq',
            'node',
            'npm',
            'npx',
            'pnpm',
            'pnpm-install',
            'web-basics',
            'web-development',
        ], $keys);

        $this->assertEqualsCanonicalizing(['agent-base', 'pnpm-install'], $manifest->stepKeys);
    }

    public function test_importing_the_same_release_again_writes_nothing(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());
        $this->recordEvents();

        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->assertNotRaised(ToolkitEntryEvent::class);
    }

    public function test_a_new_release_appends_versions_and_withdraws_what_it_no_longer_ships(): void
    {
        $this->importCatalogue('first');
        $this->importCatalogue('second');

        $kit = $this->entryWithKey('demo-kit');

        $this->assertSame(2, $this->entryWithKey('demo')->version);
        $this->assertSame(['demo@2'], $this->pinsOf($kit, 2));
        $this->assertSame(['demo@1'], $this->pinsOf($kit, 1));
        $this->assertTrue($this->entryWithKey('old-kit')->archived_at->isDefined());
    }

    public function test_a_downgrade_appends_the_older_release_as_new_heads_and_keeps_previous_pins(): void
    {
        $this->importCatalogue('first');
        $this->importCatalogue('second');
        $this->importCatalogue('first');

        $tool = $this->entryWithKey('demo');
        $kit = $this->entryWithKey('demo-kit');
        $typed = $tool->definition->typed();

        $this->assertSame(3, $tool->version);
        $this->assertInstanceOf(ToolDefinitionData::class, $typed);
        $this->assertSame(['demo'], $typed->availablePrograms());
        $this->assertSame(['demo@3'], $this->pinsOf($kit, 3));
        $this->assertSame(['demo@2'], $this->pinsOf($kit, 2));
        $this->assertTrue($this->entryWithKey('old-kit')->archived_at->isEmpty());
    }

    public function test_a_key_a_local_entry_holds_keeps_the_last_good_catalogue(): void
    {
        $this->importCatalogue('first');
        $this->createEntry('mine', $this->kitValue([]));
        $this->installCatalogue('collision');

        $this->assertThrows(
            fn () => $this->dispatch(new ImportToolkitCatalogueCommand()),
            ToolkitRefused::class,
            ToolkitRefused::catalogueCollision('mine')->getMessage(),
        );

        $this->assertSame(1, $this->entryWithKey('demo')->version);
        $this->assertTrue($this->entryWithKey('mine')->origin->is(EntryOrigin::Local));
    }

    public function test_a_step_folder_that_does_not_match_its_digest_stops_the_import(): void
    {
        $this->installCatalogue('damaged');

        $this->assertThrows(
            fn () => $this->dispatch(new ImportToolkitCatalogueCommand()),
            ToolkitRefused::class,
            ToolkitRefused::catalogueDamaged('demo-files')->getMessage(),
        );

        $this->assertSame(0, DB::table('toolkit_entries')->count());
    }

    public function test_a_step_of_dockerfile_lines_ships_without_a_folder_and_its_toolkit_keeps_its_group(): void
    {
        $this->importCatalogue('lines');

        $step = $this->entryWithKey('demo-install')->frozen();
        $toolkit = $this->entryWithKey('demo-kit')->definition->typed();

        $this->assertTrue($step->runsLines());
        $this->assertFalse($step->installsFiles());
        $this->assertSame('RUN apt-get install -y demo', $step->stepLines());
        $this->assertInstanceOf(ToolkitDefinitionData::class, $toolkit);
        $this->assertTrue($toolkit->group->is(ToolkitGroup::Build));
    }

    public function test_a_step_of_lines_that_does_not_match_its_digest_stops_the_import(): void
    {
        $this->installCatalogue('damaged-lines');

        $this->assertThrows(
            fn () => $this->dispatch(new ImportToolkitCatalogueCommand()),
            ToolkitRefused::class,
            ToolkitRefused::catalogueDamaged('demo-install')->getMessage(),
        );

        $this->assertSame(0, DB::table('toolkit_entries')->count());
    }

    /**
     * The pins of the newest revision of a kit, sorted.
     *
     * @param  string  $key
     * @return list<string>
     */
    private function sortedPins(string $key): array
    {
        $kit = $this->entryWithKey($key);
        $pins = $this->pinsOf($kit, $kit->version);

        sort($pins);

        return $pins;
    }
}
