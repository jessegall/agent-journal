<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Events\ToolkitSelectionChanged;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\SelectionReviewer;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[CommandTest(SaveToolkitSelectionCommand::class)]
final class SaveToolkitSelectionTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    private ProfileResource $worker;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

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

        $this->assertRefused(ProfileRefused::toolkitsStale(), 'save', 0, ['search@1']);
        $this->assertSame(1, $this->selection()->countChoices());
    }

    public function test_a_catalogue_that_moved_during_review_is_refused_and_the_applied_choice_stays(): void
    {
        $this->createEntry('my-kit', $this->kitValue([], ['search@1']));

        $this->save('save', 0, ['search@1']);

        $data = $this->reviewed('save', 1, ['my-kit@1']);

        $this->moveMyKit();

        $this->assertThrows(
            fn () => $this->dispatch(new SaveToolkitSelectionCommand($this->worker->id, $data)),
            ProfileRefused::class,
            ProfileRefused::toolkitPreviewChanged()->getMessage(),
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
        $this->assertRefused(ProfileRefused::noToolkitDraft(), 'discard', 3, []);
    }

    public function test_an_empty_save_appends_a_choice_that_reaches_nothing(): void
    {
        $this->save('save', 0, ['search@1']);
        $this->save('save', 1, []);

        $selection = $this->selection();

        $this->assertSame(2, $selection->countChoices());
        $this->assertSame([], $selection->applied_keys);
    }

    public function test_a_restore_appends_the_previous_choice_again(): void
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
        $this->createEntry('my-kit', $this->kitValue([], ['search@1']));

        $this->save('save', 0, ['my-kit@1']);
        $this->save('save', 1, ['search@1']);

        $this->dispatch(
            new ArchiveToolkitEntryCommand(
                $this->entryWithKey('my-kit')->id,
                ToolkitVersionData::from(['version' => 1]),
            ),
        );

        $this->assertRefused(ToolkitRefused::missing([], 'my-kit@1'), 'restore', 2, [], 1);
    }

    public function test_a_hidden_profile_takes_no_kits(): void
    {
        $hidden = $this->domain(ProfilesApi::class)->createHidden(
            'merger',
            name: 'Merger',
            program: 'claude',
            model: 'sonnet',
            brief: 'Merge the work.',
        );

        $data = SaveToolkitSelectionData::from([
            'version' => 0,
            'mode' => 'save',
            'chosen' => [],
            'preview' => '',
        ]);

        $this->assertThrows(
            fn () => $this->dispatch(new SaveToolkitSelectionCommand($hidden->id, $data)),
            ProfileRefused::class,
            ProfileRefused::toolkitsUnavailable()->getMessage(),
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
    private function reviewed(
        string $mode,
        int $version,
        array $pins,
        int $restoreVersion = 0,
    ): SaveToolkitSelectionData {
        $fields = [
            'version' => $version,
            'mode' => $mode,
            'chosen' => $pins,
            'restoreVersion' => $restoreVersion,
        ];

        $data = SaveToolkitSelectionData::from($fields);
        $review = $this->app->make(SelectionReviewer::class)->review($this->worker, $data);

        return SaveToolkitSelectionData::from([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * Asserts that the worker's Save is refused as the refusal says, whatever fingerprint it was reviewed with.
     *
     * @param  DomainRefusal  $expected
     * @param  string  $mode
     * @param  int  $version
     * @param  list<string>  $pins
     * @param  int  $restoreVersion
     * @return void
     */
    private function assertRefused(
        DomainRefusal $expected,
        string $mode,
        int $version,
        array $pins,
        int $restoreVersion = 0,
    ): void {
        try {
            $this->save($mode, $version, $pins, $restoreVersion);
        } catch (DomainRefusal $refused) {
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

        $data = UpdateToolkitEntryData::from([
            'version' => 1,
            'name' => 'My kit',
            'contents' => ['rg@1', 'search@1'],
        ]);

        $this->dispatch(new UpdateToolkitEntryCommand($kit->id, $data));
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
}
