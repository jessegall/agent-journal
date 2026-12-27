<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Events\ToolkitEntryUpdated;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateToolkitEntryCommand::class)]
final class UpdateToolkitEntryTest extends EngineTestCase
{
    use SeedsToolkitEntries;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_an_author_saves_a_second_version_and_the_first_stays_as_it_was(): void
    {
        $search = $this->seedSearch();

        $this->seedTool('jq', ['jq']);

        $this->recordEvents();

        $data = $this->update($search, 1, ['rg@1', 'jq@1']);

        $resource = $this->dispatch(new UpdateToolkitEntryCommand($search->id, $data));

        $updated = $this->entryOf($resource);

        $this->assertSame(2, $updated->version);
        $this->assertSame(2, $updated->countRevisions());

        $actual = $updated->firstRevisionsNumbered(2)->get()->reachable_keys;

        $this->assertEqualsCanonicalizing(['rg-files', 'jq-files', 'jq', 'rg', 'search'], $actual);

        $this->assertSame(['rg-files', 'rg', 'search'], $updated->firstRevisionsNumbered(1)->get()->reachable_keys);
        $this->assertRaised(ToolkitEntryUpdated::class);
    }

    public function test_saving_version_three_after_four_exists_writes_no_fifth_revision(): void
    {
        $search = $this->seedSearch();

        $data = $this->update($search, 1, ['rg@1']);

        $this->dispatch(new UpdateToolkitEntryCommand($search->id, $data));

        $stale = UpdateToolkitEntryData::validateAndCreate([
            ...$data->toArray(),
            'name' => 'Search again',
        ]);

        $this->assertRefused(ToolkitRefused::stale(), $search, $stale);
        $this->assertSame(2, DB::table('toolkit_revisions')->where('toolkit_entry_id', $search->id)->count());
    }

    public function test_an_agent_names_what_goes_in_the_kit_and_it_keeps_its_name(): void
    {
        $search = $this->seedSearch();

        $this->seedTool('jq', ['jq']);

        $data = UpdateToolkitEntryData::new(1, ['rg', 'jq']);

        $updated = $this->entryOf($this->dispatch(new UpdateToolkitEntryCommand($search->id, $data)));
        $reached = $updated->firstRevisionsNumbered(2)->get()->reachable_keys;

        $this->assertSame(2, $updated->version);
        $this->assertSame($search->name, $updated->name);
        $this->assertEqualsCanonicalizing(['rg-files', 'jq-files', 'jq', 'rg', 'search'], $reached);
    }

    public function test_a_tool_is_not_changed_by_what_goes_in_it(): void
    {
        $this->seedSearch();

        $rg = ToolkitEntry::query()->withKeys(['rg'])->sole();

        $data = UpdateToolkitEntryData::new(1, []);

        $this->assertRefused(ToolkitRefused::notToolkit(), $rg, $data);
    }

    #[WritesRecords('an entry the journal ships, which no command makes')]
    public function test_a_shipped_entry_refuses_an_edit_and_keeps_its_version(): void
    {
        $search = $this->seedSearch();

        DB::table('toolkit_entries')->where('id', $search->id)->update(['origin' => 'shipped']);

        $this->assertRefused(ToolkitRefused::shipped(), $search, $this->update($search, 1, ['rg@1']));
        $this->assertSame(1, $search->refresh()->version);
    }

    /**
     * The next revision of the kit with its tools, reviewed as the catalogue stands now.
     *
     * @param  ToolkitEntry  $kit
     * @param  int  $version
     * @param  list<string>  $tools
     * @return UpdateToolkitEntryData
     */
    private function update(ToolkitEntry $kit, int $version, array $tools): UpdateToolkitEntryData
    {
        $fields = [
            'version' => $version,
            'name' => $kit->name,
            'contents' => $tools,
        ];

        $resource = $kit->asResource();

        $change = $this->app->make(ToolkitDrafter::class)->changeOf(
            $resource,
            UpdateToolkitEntryData::validateAndCreate($fields),
        );

        $review = $this->app->make(EntryReviewer::class)->change($resource, $change);

        return UpdateToolkitEntryData::validateAndCreate([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * Asserts that the update is refused as the refusal says.
     */
    private function assertRefused(ToolkitRefused $expected, ToolkitEntry $entry, UpdateToolkitEntryData $data): void
    {
        try {
            $this->dispatch(new UpdateToolkitEntryCommand($entry->id, $data));
        } catch (ToolkitRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);

            return;
        }

        $this->fail("Updating {$entry->key} was not refused.");
    }
}
