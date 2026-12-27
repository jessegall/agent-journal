<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use App\Models\User;
use Domain\Plugins\Http\Pages\PluginUpdatePage;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginUpdatePage::class)]
final class PluginUpdatePageTest extends PluginPageTestCase
{
    private User $projectOwner;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->projectOwner = $this->newActor();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->choice = $this->switchedOnFor($this->projectOwnedBy($this->projectOwner), $release);
    }

    public function test_it_compares_the_release_of_the_project_with_the_new_one(): void
    {
        $staged = $this->stagedImport('2.0.0', ['project.read', 'checks.run'], self::CHECKS);

        $this->get($this->addressOf($staged))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Update')
            ->where('update.from', '1.0.0')
            ->where('update.to', '2.0.0')
            ->where('update.block', null)
            ->where('update.changes.1.label', __('plugins.update.rights'))
            ->has('update.changes.1.added', 1)
            ->where('update.changes.1.warning', __('plugins.update.more_access'))
            ->where('update.projects.0.href', null)
            ->where('update.form.isApproving', true)
            ->where('update.form.isReady', true)
            ->etc());
    }

    public function test_a_setting_that_does_not_fit_stops_the_update_until_it_is_cleared(): void
    {
        $settings = route('plugins.projects.settings', [$this->choice->pluginId, $this->choice->projectId]);

        $this->post($settings, [
            'seenRevision' => $this->choice->grantRevision,
            'settings' => ['level' => 'high'],
        ]);

        $next = $this->approvedImport($this->owner, '2.0.0', ['project.read']);

        $this->get($this->addressOf($next))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('update.form.misfits', ['level'])
            ->where('update.form.isReady', false)
            ->etc());

        $this->post($settings, [
            'seenRevision' => $this->choice->grantRevision + 1,
            'cleared' => 'level',
        ]);

        $this->get($this->addressOf($next))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('update.form.misfits', [])
            ->where('update.form.isReady', true)
            ->etc());
    }

    public function test_an_allowed_project_owner_reads_what_needs_the_owner_of_the_journal(): void
    {
        $this->allowProjectOwner($this->choice);

        $more = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run'], self::CHECKS);

        $this->signIn($this->projectOwner);

        $this->get($this->addressOf($more))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('update.block.title', __('plugins.refusals.grant_expanded'))
            ->where('update.form.isReady', false)
            ->where('update.projects', [])
            ->etc());
    }

    public function test_guessed_ids_and_a_viewer_who_may_not_update_find_nothing(): void
    {
        $approved = $this->approvedImport($this->owner, '2.0.0', ['project.read'], self::CHECKS);
        $base = "/plugins/{$this->choice->pluginId}/projects";

        $this->get("{$base}/01jguessedaaaaaaaaaaaaaaaa/update/{$approved->id}")->assertNotFound();
        $this->get("{$base}/{$this->choice->projectId}/update/01jguessedaaaaaaaaaaaaaaaa")->assertNotFound();

        $this->assertHiddenFromOthers([$this->addressOf($approved)]);
    }

    /**
     * The page that compares the project's release with this one.
     */
    private function addressOf(PluginReleaseResource $release): string
    {
        return route('plugins.projects.update', [$this->choice->pluginId, $this->choice->projectId, $release->id]);
    }
}
