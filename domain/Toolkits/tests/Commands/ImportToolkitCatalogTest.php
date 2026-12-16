<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Catalog\CatalogEntrySource;
use Domain\Toolkits\Catalog\ToolkitResolver;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Events\ToolkitEntryCreated;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Support\Facades\DB;

#[CommandTest(ImportToolkitCatalogCommand::class)]
final class ImportToolkitCatalogTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    public function test_the_release_ships_its_five_kits_as_shipped_entries(): void
    {
        $this->recordEvents();

        $this->dispatch(new ImportToolkitCatalogCommand());

        $search = $this->entryWithKey('search');
        $python = $this->entryWithKey('python');

        $this->assertTrue($search->origin->is(EntryOrigin::Shipped));
        $this->assertSame(['rg@1', 'fd@1'], $this->pinsOf($search, 1));
        $this->assertSame(['search-tools', 'fd', 'rg', 'search'], $search->findLatestRevision()->get()->reachable_keys);
        $this->assertInstanceOf(ToolDefinitionData::class, $python->definition->typed());
        $this->assertSame(['pip@1', 'python@1'], $this->sortedPins('python-toolkit'));
        $this->assertSame(['javascript@1', 'web-basics@1'], $this->sortedPins('web-development'));
        $this->assertSame(5, ToolkitEntry::query()->shipped()->ofType(EntryType::Toolkit)->count());
        $this->assertRaisedTimes(ToolkitEntryCreated::class, 18);
    }

    public function test_web_development_holds_each_tool_of_web_basics_and_javascript_once(): void
    {
        $this->dispatch(new ImportToolkitCatalogCommand());

        $reference = EntryReferenceData::from(['key' => 'web-development', 'version' => 1]);
        $source = $this->app->make(CatalogEntrySource::class);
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
            'web-basics',
            'web-development',
        ], $keys);

        $this->assertSame(['agent-base'], $manifest->stepKeys);
    }

    public function test_importing_the_same_release_again_writes_nothing(): void
    {
        $this->dispatch(new ImportToolkitCatalogCommand());
        $this->recordEvents();

        $this->dispatch(new ImportToolkitCatalogCommand());

        $this->assertNotRaised(ToolkitEntryEvent::class);
    }

    public function test_a_new_release_appends_versions_and_withdraws_what_it_no_longer_ships(): void
    {
        $this->importCatalog('first');
        $this->importCatalog('second');

        $kit = $this->entryWithKey('demo-kit');

        $this->assertSame(2, $this->entryWithKey('demo')->version);
        $this->assertSame(['demo@2'], $this->pinsOf($kit, 2));
        $this->assertSame(['demo@1'], $this->pinsOf($kit, 1));
        $this->assertTrue($this->entryWithKey('old-kit')->archived_at->isDefined());
    }

    public function test_a_downgrade_appends_the_older_release_as_new_heads_and_keeps_earlier_pins(): void
    {
        $this->importCatalog('first');
        $this->importCatalog('second');
        $this->importCatalog('first');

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
        $this->importCatalog('first');
        $this->createEntry('mine', 'toolkit', $this->kitValue([]));
        $this->installCatalog('collision');

        $this->assertThrows(
            fn () => $this->dispatch(new ImportToolkitCatalogCommand()),
            ToolkitRefused::class,
            ToolkitRefused::catalogCollision('mine')->getMessage(),
        );

        $this->assertSame(1, $this->entryWithKey('demo')->version);
        $this->assertTrue($this->entryWithKey('mine')->origin->is(EntryOrigin::Local));
    }

    public function test_a_step_folder_that_does_not_match_its_digest_stops_the_import(): void
    {
        $this->installCatalog('damaged');

        $this->assertThrows(
            fn () => $this->dispatch(new ImportToolkitCatalogCommand()),
            ToolkitRefused::class,
            ToolkitRefused::catalogDamaged('demo-files')->getMessage(),
        );

        $this->assertSame(0, DB::table('toolkit_entries')->count());
    }

    /**
     * The pins of the newest revision of a kit, sorted.
     *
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
