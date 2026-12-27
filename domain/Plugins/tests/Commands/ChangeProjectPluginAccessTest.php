<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Models\User;
use Domain\Plugins\Commands\ChangeProjectPluginAccess\ChangeProjectPluginAccessCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\ProjectPluginAccessData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeProjectPluginAccessCommand::class)]
final class ChangeProjectPluginAccessTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private User $owner;

    private User $manager;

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

    public function test_an_allowed_project_owner_applies_an_update_within_the_access_the_project_holds_only(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run']);
        $narrower = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $wider = $this->approvedImport($this->owner, '3.0.0', ['project.read', 'checks.run', 'skills.publish']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $this->assertRefused($this->manager, $choice, $narrower, $narrower->digest, $choice->grantRevision);

        $allowed = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new ChangeProjectPluginAccessCommand(
                $choice->pluginId,
                $choice->id,
                ProjectPluginAccessData::new(true, $choice->grantRevision),
            ),
        ));

        $this->assertRefused($this->manager, $allowed, $wider, $wider->digest, $allowed->grantRevision);

        $updated = $this->update($this->manager, $allowed, $narrower, $narrower->digest, $allowed->grantRevision);

        $this->assertSame($narrower->id, $updated->releaseId);
        $this->assertSame(['project.read'], $updated->permissions);
    }

    /**
     * The choice after the actor moved it to the release, confirmed with the digest on the revision.
     */
    private function update(
        User $actor,
        ProjectPluginResource $choice,
        PluginReleaseResource $release,
        string $digest,
        int $revision,
    ): ProjectPluginResource {
        $data = UpdateProjectPluginData::new($digest, $revision);

        return $this->asActor($actor, fn (): ProjectPluginResource => $this->dispatch(
            new UpdateProjectPluginCommand($choice->pluginId, $choice->id, $release->id, $data),
        ));
    }

    /**
     * Asserts that the actor may not move the choice to the release with the digest on the revision.
     */
    private function assertRefused(
        User $actor,
        ProjectPluginResource $choice,
        PluginReleaseResource $release,
        string $digest,
        int $revision,
    ): void {
        $this->assertThrows(
            fn () => $this->update($actor, $choice, $release, $digest, $revision),
            PluginRefused::class,
        );
    }
}
