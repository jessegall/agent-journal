<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\SelectionReviewer;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Events\ToolkitSelectionChanged;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitSelection;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[CommandTest(SaveToolkitSelectionCommand::class)]
final class SaveToolkitSelectionTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    private ProfileResource $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogCommand());

        $this->worker = $this->profile();
    }

    public function test_saving_python_and_search_records_choice_one_with_its_frozen_versions(): void
    {
        $this->recordEvents();

        $this->save('save', 0, ['python-toolkit@1', 'search@1']);

        $selection = $this->selection();
        $choice = $selection->firstChoicesNumbered(1)->get();

        $this->assertSame(1, $selection->applied_version);
        $this->assertContains('python', $selection->applied_keys);
        $this->assertContains('rg', $selection->applied_keys);
        $this->assertSame($this->worker->name, $choice->profile_name);
        $this->assertSame(['python-toolkit@1', 'search@1'], $this->pinsOfChosen($choice->manifest->chosen));
        $this->assertTrue($choice->restored_from->isEmpty());
        $this->assertRaised(ToolkitSelectionChanged::class);
    }

    public function test_a_double_save_records_one_choice(): void
    {
        $this->save('save', 0, ['search@1']);

        $this->assertRefused(ToolkitRefused::stale(), 'save', 0, ['search@1']);
        $this->assertSame(1, $this->selection()->countChoices());
    }

    public function test_a_catalogue_that_moved_during_review_is_refused_and_the_applied_choice_stays(): void
    {
        $this->createEntry('my-kit', 'toolkit', $this->kitValue([], ['search@1']));
        $this->save('save', 0, ['search@1']);

        $data = $this->reviewed('save', 1, ['my-kit@1']);

        $this->moveMyKit();

        $this->assertThrows(
            fn () => $this->dispatch(new SaveToolkitSelectionCommand($this->worker->id, $data)),
            ToolkitRefused::class,
            ToolkitRefused::previewChanged()->getMessage(),
        );
        $this->assertSame(1, $this->selection()->applied_version);
    }

    public function test_a_draft_shows_its_author_leaves_the_applied_choice_and_can_be_discarded_once(): void
    {
        $this->save('save', 0, ['python-toolkit@1']);
        $this->save('draft', 1, ['search@1']);

        $selection = $this->selection();

        $this->assertSame(1, $selection->applied_version);
        $this->assertNotContains('rg', $selection->applied_keys);
        $this->assertSame($this->current()->actor()->getKey(), $selection->draft_actor_id->get());
        $this->assertSame(['search@1'], $this->pinsOfChosen($selection->draft->get()->chosen));

        $this->save('discard', 2, []);

        $this->assertTrue($this->selection()->draft->isEmpty());
        $this->assertRefused(ToolkitRefused::noDraft(), 'discard', 3, []);
    }

    public function test_an_empty_save_appends_a_choice_that_reaches_nothing(): void
    {
        $this->save('save', 0, ['search@1']);
        $this->save('save', 1, []);

        $selection = $this->selection();

        $this->assertSame(2, $selection->countChoices());
        $this->assertSame([], $selection->applied_keys);
    }

    public function test_a_restore_appends_the_earlier_choice_again(): void
    {
        $this->save('save', 0, ['python-toolkit@1']);
        $this->save('save', 1, ['search@1']);
        $this->save('restore', 2, [], 1);

        $selection = $this->selection();
        $choice = $selection->firstChoicesNumbered(3)->get();

        $this->assertSame(3, $selection->applied_version);
        $this->assertSame(1, $choice->restored_from->get());
        $this->assertSame(['python-toolkit@1'], $this->pinsOfChosen($choice->manifest->chosen));
    }

    public function test_a_restore_of_a_choice_whose_kit_was_archived_is_refused_naming_it(): void
    {
        $this->createEntry('my-kit', 'toolkit', $this->kitValue([], ['search@1']));
        $this->save('save', 0, ['my-kit@1']);
        $this->save('save', 1, ['search@1']);
        $this->dispatch(new ArchiveToolkitEntryCommand($this->entryWithKey('my-kit')->id, ToolkitVersionData::from(['version' => 1])));

        $this->assertRefused(ToolkitRefused::missing([], 'my-kit@1'), 'restore', 2, [], 1);
    }

    public function test_a_hidden_profile_takes_no_kits(): void
    {
        $data = CreateProfileData::from([
            'name' => 'Merger',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Merge the work.',
        ]);
        $hidden = $this->domain(ProfilesApi::class)->createHidden('merger', $data);
        $save = SaveToolkitSelectionData::from([
            'version' => 0,
            'mode' => 'save',
            'chosen' => [],
            'preview' => '',
        ]);

        $this->assertThrows(
            fn () => $this->dispatch(new SaveToolkitSelectionCommand($hidden->id, $save)),
            ToolkitRefused::class,
            ToolkitRefused::profileUnavailable()->getMessage(),
        );
    }

    /**
     * Saves the worker's kits with the fingerprint of the review as it stands now.
     *
     * @param  string  $mode
     * @param  int  $version
     * @param  list<string>  $pins
     * @param  int  $restoreVersion
     * @return void
     */
    private function save(string $mode, int $version, array $pins, int $restoreVersion = 0): void
    {
        $data = $this->reviewed($mode, $version, $pins, $restoreVersion);

        $this->dispatch(new SaveToolkitSelectionCommand($this->worker->id, $data));
    }

    /**
     * The worker's Save with the fingerprint of its review as the catalogue stands now.
     *
     * @param  string  $mode
     * @param  int  $version
     * @param  list<string>  $pins
     * @param  int  $restoreVersion
     * @return SaveToolkitSelectionData
     */
    private function reviewed(string $mode, int $version, array $pins, int $restoreVersion = 0): SaveToolkitSelectionData
    {
        $fields = [
            'version' => $version,
            'mode' => $mode,
            'chosen' => array_map($this->referenceOfPin(...), $pins),
            'preview' => '',
            'restoreVersion' => $restoreVersion,
        ];
        $review = $this->app->make(SelectionReviewer::class)->review($this->worker, SaveToolkitSelectionData::from($fields));

        return SaveToolkitSelectionData::from([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * Asserts that the worker's Save is refused as the refusal says, whatever fingerprint it was reviewed with.
     *
     * @param  ToolkitRefused  $expected
     * @param  string  $mode
     * @param  int  $version
     * @param  list<string>  $pins
     * @param  int  $restoreVersion
     * @return void
     */
    private function assertRefused(ToolkitRefused $expected, string $mode, int $version, array $pins, int $restoreVersion = 0): void
    {
        try {
            $this->save($mode, $version, $pins, $restoreVersion);
        } catch (ToolkitRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);
            $this->assertSame($expected->getMessage(), $refused->getMessage());

            return;
        }

        $this->fail("The {$mode} was not refused.");
    }

    /**
     * Saves version 2 of the local kit my-kit, which now also offers rg.
     */
    private function moveMyKit(): void
    {
        $kit = $this->entryWithKey('my-kit');
        $fields = [
            'version' => 1,
            'name' => 'My kit',
            'definition' => [
                'type' => 'toolkit',
                'value' => $this->kitValue(['rg@1'], ['search@1']),
            ],
            'preview' => '',
        ];
        $review = $this->app->make(EntryReviewer::class)->change($kit->asResource(), UpdateToolkitEntryData::from($fields));
        $update = UpdateToolkitEntryData::from([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);

        $this->dispatch(new UpdateToolkitEntryCommand($kit->id, $update));
    }

    /**
     * The worker's selection.
     */
    private function selection(): ToolkitSelection
    {
        return ToolkitSelection::query()->forProfile($this->worker->id)->sole();
    }

    /**
     * The pins of the chosen kits, written as key@version.
     *
     * @param  list<EntryReferenceData>  $chosen
     * @return list<string>
     */
    private function pinsOfChosen(array $chosen): array
    {
        return array_map(static fn (EntryReferenceData $reference): string => $reference->pin(), $chosen);
    }

    /**
     * The reference of a pin written as key@version.
     *
     * @return array{key: string, version: int}
     */
    private function referenceOfPin(string $pin): array
    {
        [$key, $version] = explode('@', $pin);

        return [
            'key' => $key,
            'version' => (int) $version,
        ];
    }
}
