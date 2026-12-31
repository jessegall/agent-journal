<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Models\User;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Tests\Support\ScansWithImage;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RestoreProjectPluginCommand::class)]
final class RestoreProjectPluginTest extends EngineTestCase
{
    use ScansWithImage;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string OTHER_PROJECT = '01JOTHERPROJECTAAAAAAAAAAA';

    private User $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->journalOwner();

        $this->useImportedReleases($this->owner->actorId());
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

    public function test_an_owner_restores_one_projects_earlier_release_and_the_other_project_keeps_its_version(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run']);
        $choice = $this->updated($this->switchedOn($this->owner, $first, self::PROJECT), $second);
        $other = $this->updated($this->switchedOn($this->owner, $first, self::OTHER_PROJECT), $second);

        $this->recordEvents();

        $restored = $this->restore($choice);

        $this->assertSame($first->id, $restored->releaseId);
        $this->assertSame(['project.read'], $restored->permissions);
        $this->assertSame([], $restored->settings);
        $this->assertTrue($restored->previousReleaseId->isEmpty());
        $this->assertSame($choice->grantRevision + 1, $restored->grantRevision);
        $this->assertSame($second->id, $this->stored($other)->release_id);
        $this->assertRaised(ProjectPluginUpdated::class);
        $this->assertThrows(fn () => $this->restore($restored), PluginRefused::class);
    }

    public function test_a_check_queued_under_the_grant_before_the_restore_is_cancelled(): void
    {
        Queue::fake();

        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => self::SCANNER_CHECKER,
        ]);

        $choice = $this->updated($this->switchedOn($this->owner, $first, self::PROJECT), $second);

        $run = $this->asActor($this->owner, fn () => $this->dispatch(
            new StartPluginCheckCommand($choice->pluginId, self::PROJECT),
        ));

        $this->restore($choice);

        $stored = Plugin::query()->findOrFail($choice->pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame(CheckRunState::Cancelled, $stored->state);
        $this->assertTrue($stored->checkout_id->isSameAs($choice->checkoutId));
    }

    public function test_a_revoked_earlier_release_or_a_stale_revision_is_not_restored_and_its_files_stay(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $choice = $this->updated($this->switchedOn($this->owner, $first, self::PROJECT), $second);

        $this->assertThrows(
            fn () => $this->restoreOn($choice, $choice->grantRevision - 1),
            PluginRefused::class,
        );

        $this->asActor($this->owner, fn () => $this->dispatch(
            new RevokePluginReleaseCommand($first->pluginId, $first->id),
        ));

        $this->assertThrows(fn () => $this->restore($choice), PluginRefused::class);
        $this->assertSame($second->id, $this->stored($choice)->release_id);
        $this->assertTrue($this->app->make(PluginReleaseDisk::class)->holds($first->digest));
    }

    public function test_the_files_of_a_revoked_release_no_project_uses_or_can_restore_are_deleted(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $unused = $this->approvedImport($this->owner, '2.0.0', ['project.read']);

        $this->switchedOn($this->owner, $first, self::PROJECT);

        $this->asActor($this->owner, fn () => $this->dispatch(
            new RevokePluginReleaseCommand($unused->pluginId, $unused->id),
        ));

        $releases = $this->app->make(PluginReleaseDisk::class);

        $this->assertFalse($releases->holds($unused->digest));
        $this->assertTrue($releases->holds($first->digest));
    }

    /**
     * The choice after the owner moved it to the release it was shown.
     */
    private function updated(ProjectPluginResource $choice, PluginReleaseResource $release): ProjectPluginResource
    {
        $data = UpdateProjectPluginData::new($release->digest, $choice->grantRevision);

        return $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new UpdateProjectPluginCommand($choice->pluginId, $choice->id, $release->id, $data),
        ));
    }

    /**
     * The choice after the owner restored its earlier release on the choice's revision.
     */
    private function restore(ProjectPluginResource $choice): ProjectPluginResource
    {
        return $this->restoreOn($choice, $choice->grantRevision);
    }

    /**
     * The choice after the owner restored its earlier release on the revision.
     */
    private function restoreOn(ProjectPluginResource $choice, int $revision): ProjectPluginResource
    {
        $data = RestoreProjectPluginData::new($revision);

        return $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new RestoreProjectPluginCommand($choice->pluginId, $choice->id, $data),
        ));
    }

    /**
     * The choice as it is stored now.
     */
    private function stored(ProjectPluginResource $choice): ProjectPlugin
    {
        return Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);
    }
}
