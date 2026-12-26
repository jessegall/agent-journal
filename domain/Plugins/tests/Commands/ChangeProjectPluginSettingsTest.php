<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Models\User;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChangeProjectPluginSettingsCommand::class)]
final class ChangeProjectPluginSettingsTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    /**
     * The settings every imported release here declares.
     */
    private const array SETTINGS = [
        'settings' => [
            'level' => ['type' => 'choice', 'choices' => ['low', 'high'], 'default' => 'low'],
            'strict' => ['type' => 'flag', 'default' => false],
        ],
    ];

    private User $owner;

    private User $manager;

    private PluginReleaseResource $release;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->newActor();
        $this->owner = $this->journalOwner();

        $this->useImportedReleases($this->manager->actorId());

        $this->release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::SETTINGS);
        $this->choice = $this->switchedOn($this->owner, $this->release, self::PROJECT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_an_owner_sets_typed_values_narrower_paths_and_when_checks_run_as_a_new_revision(): void
    {
        $this->recordEvents();

        $data = UpdateProjectPluginSettingsData::new(
            ['level' => 'high', 'strict' => true],
            ['src/Models/**'],
            CheckRuns::Manual,
            $this->choice->grantRevision,
        );

        $changed = $this->change($this->owner, $this->choice, $data);

        $this->assertSame(['level' => 'high', 'strict' => true], $changed->settings);
        $this->assertSame(['src/Models/**'], $changed->eligiblePaths);
        $this->assertSame(CheckRuns::Manual, $changed->checkRuns);
        $this->assertSame($this->choice->grantRevision + 1, $changed->grantRevision);
        $this->assertRaised(ProjectPluginUpdated::class);
    }

    public function test_a_bad_value_an_undeclared_setting_an_outside_path_or_a_stale_revision_is_refused(): void
    {
        $revision = $this->choice->grantRevision;

        $refused = [
            UpdateProjectPluginSettingsData::new(['level' => 'extreme'], [], CheckRuns::AfterEdits, $revision),
            UpdateProjectPluginSettingsData::new(['strict' => 'yes'], [], CheckRuns::AfterEdits, $revision),
            UpdateProjectPluginSettingsData::new(['network' => true], [], CheckRuns::AfterEdits, $revision),
            UpdateProjectPluginSettingsData::new([], ['../secrets/**'], CheckRuns::AfterEdits, $revision),
            UpdateProjectPluginSettingsData::new([], ['/etc'], CheckRuns::AfterEdits, $revision),
            UpdateProjectPluginSettingsData::new([], [], CheckRuns::AfterEdits, $revision - 1),
        ];

        foreach ($refused as $data) {
            $this->assertThrows(fn () => $this->change($this->owner, $this->choice, $data), PluginRefused::class);
        }

        $this->assertThrows(
            fn () => $this->change(
                $this->manager,
                $this->choice,
                UpdateProjectPluginSettingsData::new(['level' => 'high'], [], CheckRuns::AfterEdits, $revision),
            ),
            PluginRefused::class,
        );
    }

    public function test_restoring_the_earlier_release_brings_back_the_settings_it_had(): void
    {
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read'], self::SETTINGS);

        $high = UpdateProjectPluginSettingsData::new(
            ['level' => 'high'],
            [],
            CheckRuns::AfterEdits,
            $this->choice->grantRevision,
        );

        $set = $this->change($this->owner, $this->choice, $high);

        $updated = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new UpdateProjectPluginCommand(
                $set->pluginId,
                $set->id,
                $second->id,
                UpdateProjectPluginData::new($second->digest, $set->grantRevision),
            ),
        ));

        $revision = $updated->grantRevision;
        $low = UpdateProjectPluginSettingsData::new(['level' => 'low'], [], CheckRuns::AfterEdits, $revision);
        $lowered = $this->change($this->owner, $updated, $low);

        $restored = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new RestoreProjectPluginCommand(
                $lowered->pluginId,
                $lowered->id,
                RestoreProjectPluginData::new($lowered->grantRevision),
            ),
        ));

        $this->assertSame($this->release->id, $restored->releaseId);
        $this->assertSame(['level' => 'high'], $restored->settings);
    }

    /**
     * The choice after the actor set its settings.
     */
    private function change(
        User $actor,
        ProjectPluginResource $choice,
        UpdateProjectPluginSettingsData $data,
    ): ProjectPluginResource {
        return $this->asActor($actor, fn (): ProjectPluginResource => $this->dispatch(
            new ChangeProjectPluginSettingsCommand($choice->pluginId, $choice->id, $data),
        ));
    }
}
