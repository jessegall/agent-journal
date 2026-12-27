<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(CopyToolkitEntryCommand::class)]
final class CopyToolkitEntryTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_a_copy_of_an_older_version_starts_at_one_with_its_pins_and_the_original_keeps_its_version(): void
    {
        $search = $this->seedSearch();

        $this->seedTool('jq', ['jq']);

        $data = UpdateToolkitEntryData::new(1, ['rg@1', 'jq@1']);

        $this->dispatch(new UpdateToolkitEntryCommand($search->id, $data));

        $copy = $this->entryOf(
            $this->dispatch(new CopyToolkitEntryCommand($search->id, $this->copy($search, 1, 'my-search', []))),
        );

        $this->assertSame(1, $copy->version);
        $this->assertTrue($copy->origin->is(EntryOrigin::Local));
        $original = $search->firstRevisionsNumbered(1)->get()->definition->value;

        $this->assertEquals([...$original, 'group' => ToolkitGroup::Custom->value], $copy->definition->value);
        $this->assertSame(2, $search->refresh()->version);
    }

    #[WritesRecords('an entry the journal ships, which no command makes')]
    public function test_a_shipped_entry_can_be_copied(): void
    {
        $search = $this->seedSearch();

        DB::table('toolkit_entries')->where('id', $search->id)->update(['origin' => 'shipped']);

        $resource = $this->dispatch(
            new CopyToolkitEntryCommand($search->id, $this->copy($search->refresh(), 1, 'my-search', [])),
        );

        $copy = $this->entryOf(
            $resource,
        );

        $this->assertTrue($copy->origin->is(EntryOrigin::Local));
    }

    public function test_a_copied_tool_offers_its_programs_under_free_names_only(): void
    {
        $this->seedSearch();

        $rg = ToolkitEntry::query()->withKeys(['rg'])->sole();

        $resource = $this->dispatch(new CopyToolkitEntryCommand($rg->id, $this->copy($rg, 1, 'ripgrep', [
            'rg' => 'ripgrep',
        ])));

        $copy = $this->entryOf($resource);

        $typed = $copy->definition->typed();

        $this->assertInstanceOf(ToolDefinitionData::class, $typed);
        $this->assertSame(['ripgrep' => 'rg'], $typed->programs);

        $this->assertRefused(ToolkitRefused::programTaken('rg', 'rg'), $rg, $this->unreviewedCopy(1, 'rg-two', [
            'rg' => 'rg',
        ]));

        $this->assertRefused(ToolkitRefused::exports(), $rg, $this->unreviewedCopy(1, 'rg-three', []));
    }

    public function test_a_shipped_install_step_cannot_be_copied_and_an_archive_step_moves_to_its_new_folder(): void
    {
        $this->importCatalogue('two-steps');

        $this->seedTool('Tool', ['tool']);

        $shipped = ToolkitEntry::query()->withKeys(['demo-files'])->sole();
        $archive = ToolkitEntry::query()->withKeys(['tool-files'])->sole();

        $this->assertRefused(ToolkitRefused::notRelocatable(), $shipped, $this->unreviewedCopy(1, 'my-files', []));

        $copy = $this->entryOf(
            $this->dispatch(new CopyToolkitEntryCommand($archive->id, $this->copy($archive, 1, 'my-files', []))),
        );

        $this->assertSame('/opt/programs/my-files/bin/tool', $copy->definition->value['inputs']['exports']['tool']);
    }

    /**
     * The copy of the revision under the key, reviewed as the catalogue stands now.
     *
     * @param  ToolkitEntry  $entry
     * @param  int  $revision
     * @param  string  $key
     * @param  array<string, string>  $exports
     * @return CopyToolkitEntryData
     */
    private function copy(ToolkitEntry $entry, int $revision, string $key, array $exports): CopyToolkitEntryData
    {
        $unreviewed = $this->unreviewedCopy($revision, $key, $exports);
        $copy = $this->app->make(ToolkitDrafter::class)->copyOf($entry->asResource(), $unreviewed);
        $source = $entry->frozenRevision($revision);
        $review = $this->app->make(EntryReviewer::class)->copy($source, $copy);

        return CopyToolkitEntryData::validateAndCreate([
            ...$unreviewed->toArray(),
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * The copy of the revision under a name its key is made of, without a review, as an agent sends it.
     *
     * @param  int  $revision
     * @param  string  $key
     * @param  array<string, string>  $exports
     * @return CopyToolkitEntryData
     */
    private function unreviewedCopy(int $revision, string $key, array $exports): CopyToolkitEntryData
    {
        return CopyToolkitEntryData::new(ucfirst($key), $exports, $revision);
    }

    /**
     * Asserts that the copy is refused as the refusal says.
     */
    private function assertRefused(ToolkitRefused $expected, ToolkitEntry $entry, CopyToolkitEntryData $data): void
    {
        try {
            $this->dispatch(new CopyToolkitEntryCommand($entry->id, $data));
        } catch (ToolkitRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);

            return;
        }

        $this->fail("Copying {$entry->key} as {$data->name} was not refused.");
    }
}
