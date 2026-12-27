<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UpdateProjectPluginSettingsController::class)]
final class UpdateProjectPluginSettingsControllerTest extends PluginPageTestCase
{
    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
    }

    public function test_one_change_leaves_every_other_setting_as_it_was(): void
    {
        $revision = $this->choice->grantRevision;

        $this->post($this->address(), [
            'seenRevision' => $revision,
            'settings' => ['level' => 'high'],
        ])
            ->assertRedirect();

        $this->post($this->address(), [
            'seenRevision' => $revision + 1,
            'checked' => ['app/Models/**'],
        ])
            ->assertRedirect();

        $this->post($this->address(), [
            'seenRevision' => $revision + 2,
            'checkRuns' => 'manual',
        ])->assertRedirect();

        $stored = $this->storedChoice($this->choice);

        $this->assertSame('high', $stored->settings['level']);
        $this->assertSame(['app/Models/**'], $stored->eligible_paths);
        $this->assertSame(CheckRuns::Manual, $stored->check_runs);
    }

    public function test_a_value_that_does_not_fit_and_a_stale_revision_change_nothing(): void
    {
        $revision = $this->choice->grantRevision;

        $this->post($this->address(), [
            'seenRevision' => $revision,
            'settings' => ['level' => 'extreme'],
        ]);

        $this->post($this->address(), [
            'seenRevision' => $revision - 1,
            'settings' => ['level' => 'high'],
        ]);

        $this->assertSame($revision, $this->storedChoice($this->choice)->grant_revision);
    }

    public function test_clearing_a_setting_leaves_the_others(): void
    {
        $revision = $this->choice->grantRevision;

        $this->post($this->address(), [
            'seenRevision' => $revision,
            'settings' => ['level' => 'high', 'strict' => true],
        ]);

        $this->post($this->address(), [
            'seenRevision' => $revision + 1,
            'cleared' => 'level',
        ])->assertRedirect();

        $this->assertSame(['strict' => true], $this->storedChoice($this->choice)->settings);
    }

    public function test_each_list_of_folders_is_saved_without_the_other(): void
    {
        $revision = $this->choice->grantRevision;

        $this->post($this->address(), ['seenRevision' => $revision, 'checked' => ['app']])->assertRedirect();
        $this->post($this->address(), ['seenRevision' => $revision + 1, 'leftOut' => ['**/tests']])->assertRedirect();

        $stored = $this->storedChoice($this->choice);

        $this->assertSame(['app'], $stored->eligible_paths);
        $this->assertSame(['**/tests'], $stored->left_out_paths);
    }

    public function test_a_folder_outside_the_project_and_one_to_check_without_files_are_refused(): void
    {
        $this->readFiles($this->choice, ['app/A.php']);

        $revision = $this->choice->grantRevision;

        $refusals = [
            [['leftOut' => ['../other']], 'outside'],
            [['checked' => ['spec']], 'no_matches'],
        ];

        foreach ($refusals as [$change, $reason]) {
            $this->post($this->address(), ['seenRevision' => $revision, ...$change])
                ->assertSessionHasErrors(['folder' => __("plugins.project_plugin_settings_request.{$reason}")]);
        }

        $this->post($this->address(), ['seenRevision' => $revision, 'leftOut' => ['**/bin', '**/.next']])
            ->assertSessionHasNoErrors();

        $this->assertSame(['**/bin', '**/.next'], $this->storedChoice($this->choice)->left_out_paths);
    }

    public function test_a_guessed_project_and_someone_who_does_not_own_the_journal_change_nothing(): void
    {
        $change = [
            'seenRevision' => $this->choice->grantRevision,
            'settings' => ['level' => 'high'],
        ];

        $this->post("/plugins/{$this->choice->pluginId}/projects/01jguessedaaaaaaaaaaaaaaaa/settings", $change)
            ->assertNotFound();

        $this->signIn($this->newActor());
        $this->post($this->address(), $change)->assertNotFound();

        $this->assertSame($this->choice->grantRevision, $this->storedChoice($this->choice)->grant_revision);
    }

    /**
     * Where a change of the choice is sent.
     */
    private function address(): string
    {
        return route('plugins.projects.settings', [$this->choice->pluginId, $this->choice->projectId]);
    }
}
