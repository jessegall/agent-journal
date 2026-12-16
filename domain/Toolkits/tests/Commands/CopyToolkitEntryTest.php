<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Illuminate\Support\Facades\DB;

#[CommandTest(CopyToolkitEntryCommand::class)]
final class CopyToolkitEntryTest extends EngineTestCase
{
    use SeedsToolkitEntries;

    public function test_a_copy_of_an_older_version_starts_at_one_with_its_pins_and_the_original_keeps_its_own(): void
    {
        $search = $this->seedSearch();

        $this->createEntry('jq', 'tool', $this->toolValue('rg-files', ['jq']));

        $fields = [
            'version' => 1,
            'name' => 'Search',
            'definition' => [
                'type' => 'toolkit',
                'value' => $this->kitValue(['rg@1', 'jq@1']),
            ],
            'preview' => '',
        ];
        $review = $this->app->make(EntryReviewer::class)->change($search->asResource(), UpdateToolkitEntryData::from($fields));
        $update = UpdateToolkitEntryData::from([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);

        $this->dispatch(new UpdateToolkitEntryCommand($search->id, $update));

        $copy = $this->entryOf($this->dispatch(new CopyToolkitEntryCommand($search->id, $this->copy($search, 1, 'my-search', []))));

        $this->assertSame(1, $copy->version);
        $this->assertTrue($copy->origin->is(EntryOrigin::Local));
        $this->assertEquals($search->firstRevisionsNumbered(1)->get()->definition, $copy->definition);
        $this->assertSame(2, $search->refresh()->version);
    }

    public function test_a_shipped_entry_can_be_copied(): void
    {
        $search = $this->seedSearch();

        DB::table('toolkit_entries')->where('id', $search->id)->update(['origin' => 'shipped']);

        $copy = $this->entryOf($this->dispatch(new CopyToolkitEntryCommand($search->id, $this->copy($search->refresh(), 1, 'my-search', []))));

        $this->assertTrue($copy->origin->is(EntryOrigin::Local));
    }

    public function test_a_copied_tool_offers_its_programs_under_free_names_only(): void
    {
        $this->seedSearch();

        $rg = ToolkitEntry::query()->withKeys(['rg'])->sole();
        $copy = $this->entryOf($this->dispatch(new CopyToolkitEntryCommand($rg->id, $this->copy($rg, 1, 'ripgrep', ['rg' => 'ripgrep']))));
        $typed = $copy->definition->typed();

        $this->assertInstanceOf(ToolDefinitionData::class, $typed);
        $this->assertSame(['ripgrep' => 'rg'], $typed->programs);
        $this->assertRefused(ToolkitRefused::programTaken('rg', 'rg'), $rg, $this->unreviewedCopy(1, 'rg-two', ['rg' => 'rg']));
        $this->assertRefused(ToolkitRefused::exports(), $rg, $this->unreviewedCopy(1, 'rg-three', []));
    }

    public function test_a_shipped_install_step_cannot_be_copied_and_an_archive_step_moves_to_its_new_folder(): void
    {
        $this->seedStep('rg-files');
        $this->seedStep('tool-files', 'archive', [
            'files' => [
                [
                    'destination' => '/opt/programs/tool-files/bin/tool',
                ],
            ],
        ]);

        $shipped = ToolkitEntry::query()->withKeys(['rg-files'])->sole();
        $archive = ToolkitEntry::query()->withKeys(['tool-files'])->sole();

        $this->assertRefused(ToolkitRefused::notRelocatable(), $shipped, $this->unreviewedCopy(1, 'my-files', []));

        $copy = $this->entryOf($this->dispatch(new CopyToolkitEntryCommand($archive->id, $this->copy($archive, 1, 'my-files', []))));

        $this->assertSame('/opt/programs/my-files/bin/tool', $copy->definition->value['inputs']['files'][0]['destination']);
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
        $source = $entry->revisionToCopy($revision);
        $review = $this->app->make(EntryReviewer::class)->copy($source, $unreviewed);

        return CopyToolkitEntryData::from([
            ...$unreviewed->toArray(),
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * The copy of the revision under the key without a review, for a copy that is refused before its review.
     *
     * @param  int  $revision
     * @param  string  $key
     * @param  array<string, string>  $exports
     * @return CopyToolkitEntryData
     */
    private function unreviewedCopy(int $revision, string $key, array $exports): CopyToolkitEntryData
    {
        return CopyToolkitEntryData::from([
            'revision' => $revision,
            'key' => $key,
            'name' => ucfirst($key),
            'exports' => $exports,
            'preview' => '',
        ]);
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

        $this->fail("Copying {$entry->key} as {$data->key} was not refused.");
    }
}
