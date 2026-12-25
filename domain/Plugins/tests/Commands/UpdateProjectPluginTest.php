<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Commands\UpdateProjectPluginAccess\UpdateProjectPluginAccessCommand;
use Domain\Plugins\Data\ProjectPluginAccessData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateProjectPluginCommand::class)]
#[CommandTest(UpdateProjectPluginAccessCommand::class)]
final class UpdateProjectPluginTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string OTHER_PROJECT = '01JOTHERPROJECTAAAAAAAAAAA';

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

    public function test_an_owner_moves_one_project_to_the_reviewed_release_and_the_other_project_keeps_its_own(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);
        $other = $this->switchedOn($this->owner, $first, self::OTHER_PROJECT);

        $this->recordEvents();

        $updated = $this->update($this->owner, $choice, $second, $second->digest, $choice->grantRevision);

        $this->assertSame($second->id, $updated->releaseId);
        $this->assertSame($first->id, $updated->previousReleaseId->get());
        $this->assertSame(['project.read', 'checks.run'], $updated->permissions);
        $this->assertSame(['project.read'], $updated->previousPermissions);
        $this->assertSame($choice->grantRevision + 1, $updated->grantRevision);
        $this->assertSame($first->id, $this->stored($other)->release_id);
        $this->assertRaised(ProjectPluginUpdated::class);
    }

    public function test_a_stale_digest_or_revision_and_a_second_update_on_one_revision_keep_the_old_release(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $third = $this->approvedImport($this->owner, '3.0.0', ['project.read']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);
        $revision = $choice->grantRevision;

        $this->assertRefused($this->owner, $choice, $second, $first->digest, $revision);
        $this->assertRefused($this->owner, $choice, $second, $second->digest, $revision - 1);
        $this->assertSame($first->id, $this->stored($choice)->release_id);

        $this->update($this->owner, $choice, $second, $second->digest, $revision);

        $this->assertRefused($this->owner, $choice, $third, $third->digest, $revision);
        $this->assertSame($second->id, $this->stored($choice)->release_id);
    }

    public function test_an_allowed_project_owner_applies_an_update_within_the_access_the_project_holds_only(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run']);
        $narrower = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $wider = $this->approvedImport($this->owner, '3.0.0', ['project.read', 'checks.run', 'skills.publish']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $this->assertRefused($this->manager, $choice, $narrower, $narrower->digest, $choice->grantRevision);

        $allowed = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new UpdateProjectPluginAccessCommand(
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

    public function test_an_unknown_check_protocol_or_wider_check_paths_for_a_project_owner_are_refused(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read'], [
            'checks' => [['id' => 'uncommitted', 'paths' => ['app/**/*.php']]],
        ]);
        $unknownProtocol = $this->approvedImport($this->owner, '2.0.0', ['project.read'], ['protocolVersion' => 2]);
        $widerPaths = $this->approvedImport($this->owner, '3.0.0', ['project.read'], [
            'checks' => [['id' => 'uncommitted', 'paths' => ['**/*.php']]],
        ]);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $this->assertRefused($this->owner, $choice, $unknownProtocol, $unknownProtocol->digest, $choice->grantRevision);

        $allowed = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch(
            new UpdateProjectPluginAccessCommand(
                $choice->pluginId,
                $choice->id,
                ProjectPluginAccessData::new(true, $choice->grantRevision),
            ),
        ));

        $this->assertRefused($this->manager, $allowed, $widerPaths, $widerPaths->digest, $allowed->grantRevision);
        $this->assertSame($first->id, $this->stored($choice)->release_id);
    }

    public function test_a_tag_that_moved_stages_no_release_so_the_project_keeps_its_own(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $containers->method('result')->willReturn(new ContainerResult(new Some(0), "result\tmoved\n"));
        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $source = StagePluginReleaseData::new(
            PluginSourceType::Git,
            'https://git.example/imported.git',
            'v2.0.0',
            '0123456789abcdef0123456789abcdef01234567',
        );

        $this->assertThrows(
            fn () => $this->asActor($this->owner, fn () => $this->dispatch(new StagePluginReleaseCommand($source))),
            PluginRefused::class,
        );
        $this->assertSame(1, Plugin::query()->findOrFail($choice->pluginId)->releases()->count());
        $this->assertSame($first->id, $this->stored($choice)->release_id);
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

    /**
     * The choice as it is stored now.
     */
    private function stored(ProjectPluginResource $choice): ProjectPlugin
    {
        return Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);
    }
}
