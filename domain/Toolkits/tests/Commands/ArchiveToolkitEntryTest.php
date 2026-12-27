<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Events\ToolkitEntryArchived;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ArchiveToolkitEntryCommand::class)]
final class ArchiveToolkitEntryTest extends EngineTestCase
{
    use SeedsToolkitEntries;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_an_unused_local_entry_is_archived_and_its_key_stays_reserved(): void
    {
        $search = $this->seedSearch();

        $this->recordEvents();

        $archived = $this->entryOf(
            $this->dispatch(new ArchiveToolkitEntryCommand($search->id, ToolkitVersionData::new(1))),
        );

        $this->assertSame(2, $archived->version);
        $this->assertTrue(ToolkitEntry::query()->available()->whereKey($search->id)->doesntExist());

        $condition = $this->app->make(RecordTypeRegistry::class)
            ->findRecord(RecordReference::to(ToolkitEntry::class, $search->id))
            ->isEmpty();

        $this->assertTrue(
            $condition,
        );

        $this->assertSame(1, $archived->countRevisions());
        $this->assertRaised(ToolkitEntryArchived::class);
        $this->assertSame('search-2', $this->createEntry('search', $this->kitValue(['rg@1']))->key);
    }

    public function test_an_entry_still_named_by_kits_lists_every_blocker_and_is_archived_once_they_let_go(): void
    {
        $this->seedSearch();

        $this->createEntry('web', $this->kitValue([], ['search@1']));

        $rg = ToolkitEntry::query()->withKeys(['rg'])->sole();

        try {
            $this->dispatch(new ArchiveToolkitEntryCommand($rg->id, ToolkitVersionData::new(1)));

            $this->fail('Archiving rg was not refused.');
        } catch (ToolkitRefused $refused) {
            $this->assertEquals(ToolkitRefused::inUse(2, ['search', 'web']), $refused);
        }

        foreach (['web', 'search'] as $key) {
            $kit = ToolkitEntry::query()->withKeys([$key])->sole();

            $this->dispatch(new ArchiveToolkitEntryCommand($kit->id, ToolkitVersionData::new(1)));
        }

        $archived = $this->entryOf(
            $this->dispatch(new ArchiveToolkitEntryCommand($rg->id, ToolkitVersionData::new(1))),
        );

        $this->assertTrue($archived->archived_at->isDefined());
    }

    #[WritesRecords('an entry the journal ships, which no command makes')]
    public function test_archiving_twice_removes_once_and_a_shipped_entry_is_never_archived(): void
    {
        $search = $this->seedSearch();

        $this->dispatch(new ArchiveToolkitEntryCommand($search->id, ToolkitVersionData::new(1)));

        $this->assertThrows(
            fn () => $this->dispatch(new ArchiveToolkitEntryCommand($search->id, ToolkitVersionData::new(1))),
            ToolkitRefused::class,
        );

        $rg = ToolkitEntry::query()->withKeys(['rg'])->sole();

        DB::table('toolkit_entries')->where('id', $rg->id)->update(['origin' => 'shipped']);

        $this->assertThrows(
            fn () => $this->dispatch(new ArchiveToolkitEntryCommand($rg->id, ToolkitVersionData::new(1))),
            ToolkitRefused::class,
        );

        $this->assertSame(1, $rg->refresh()->version);
    }
}
