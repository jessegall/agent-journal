<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Http\Controllers\CreateDesignSystemController;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\MakesSystemZips;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDesignSystemController::class)]
final class CreateDesignSystemTest extends EngineTestCase
{
    use MakesSystemZips;
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        $this->fakeStillContainer();
    }

    public function test_a_person_brings_a_system_in_and_its_preview_is_a_still_screen_with_its_styles(): void
    {
        $user = $this->actor();

        $this->post(route('artifacts.design_systems.create'), [
            'file' => $this->upload($this->systemFiles()),
            'title' => 'Spoke',
        ])->assertRedirect();

        $system = Artifact::query()->sole();

        $this->assertSame([ArtifactType::System, 'Spoke', 1], [$system->type, $system->title, $system->version]);
        $this->assertSame($user->actorId(), $system->actor_id);
        $this->assertArrayNotHasKey('components/bundle.js', $this->contentsOf($system->id, 1));

        $screens = ArtifactScreen::query()->orderBy('position')->get();

        $this->assertSame(['basics.html', 'Button'], $screens->pluck('name')->all());
        $this->assertSame(240, $screens->last()->height);
        $this->assertSame(ScreenState::Shown, $screens->last()->state);

        $html = Storage::disk('artifacts')->get($this->keptPath($screens->last()->file_digest->get()));

        $this->assertStringContainsString('--blue:#2f6cc9', (string) $html);
        $this->assertStringContainsString('.spoke-button', (string) $html);
    }

    public function test_a_user_who_does_not_own_the_journal_leaves_the_choice_of_the_owner(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));
        $this->actor();
        $this->withExceptionHandling();

        $this->post(route('artifacts.design_systems.create'), [
            'file' => $this->upload($this->systemFiles()),
            'title' => 'Spoke',
            'asDefault' => true,
        ]);

        $choice = $this->choiceOf(ArtifactSystemChoice::JOURNAL);

        $this->assertSame([$id, $owner->actorId()], [$choice?->artifact_id, $choice?->chosen_by]);
    }

    public function test_a_zip_with_something_wrong_makes_nothing_and_says_what(): void
    {
        $this->actor();
        $files = $this->systemFiles();

        unset($files['tokens.json']);

        $this->post(route('artifacts.design_systems.create'), [
            'file' => $this->upload($files),
            'title' => 'Spoke',
        ])->assertRedirect()->assertInertiaFlash('zipReport.wrong.0.title', __('artifacts.zip.no_tokens'));

        $this->assertSame(0, Artifact::query()->count());
        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    public function test_checking_a_zip_keeps_none_of_it(): void
    {
        $this->actor();

        $this->post(route('artifacts.design_systems.check'), ['file' => $this->upload($this->systemFiles())])
            ->assertRedirect()
            ->assertInertiaFlash('zipReport.title', 'Spoke');

        $this->assertSame(0, Artifact::query()->count());
        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    public function test_a_later_publish_may_not_take_the_stylesheet_away(): void
    {
        $user = $this->actor();

        $this->post(route('artifacts.design_systems.create'), [
            'file' => $this->upload($this->systemFiles()),
            'title' => 'Spoke',
        ]);

        $this->expectException(ArtifactRefused::class);

        $this->publish($user, Artifact::query()->sole()->id, 1, [], ['components/bundle.css']);
    }

    /**
     * @param  array<string, string>  $files
     * @return UploadedFile
     */
    private function upload(array $files): UploadedFile
    {
        return new UploadedFile($this->zipOf($files), 'spoke.zip', 'application/zip', null, true);
    }

    /**
     * Where the disk keeps the file of the digest.
     */
    private function keptPath(string $digest): string
    {
        return substr($digest, 0, 2).'/'.$digest;
    }
}
