<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Models\User;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginController;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UpdateProjectPluginController::class)]
final class UpdateProjectPluginControllerTest extends PluginPageTestCase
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

    public function test_the_owner_approves_a_staged_release_and_updates_in_one_go(): void
    {
        $staged = $this->stagedImport('2.0.0', ['project.read', 'checks.run'], self::CHECKS);

        $this->post($this->addressOf($staged), $this->values($staged))
            ->assertRedirect(route('plugins.projects.show', [$this->choice->pluginId, $this->choice->projectId]));

        $this->assertReleaseIs($staged->id);
        $this->assertTrue($this->storedChoice($this->choice)->release->isUsable());
    }

    public function test_a_stale_revision_and_another_copy_leave_the_project_on_its_release(): void
    {
        $approved = $this->approvedImport($this->owner, '2.0.0', ['project.read'], self::CHECKS);
        $staged = $this->stagedImport('3.0.0', ['project.read'], self::CHECKS);

        $this->post($this->addressOf($approved), [
            ...$this->values($approved),
            'seenRevision' => $this->choice->grantRevision - 1,
        ])->assertInertiaFlash(PluginRefusals::VALUE_NAME);

        $this->post($this->addressOf($staged), $this->values($approved))->assertInertiaFlash(PluginRefusals::VALUE_NAME);

        $this->assertReleaseIs($this->choice->releaseId);
    }

    public function test_a_refused_update_leaves_the_release_waiting_for_approval(): void
    {
        $staged = $this->stagedImport('2.0.0', ['project.read'], self::CHECKS);

        $this->post($this->addressOf($staged), [
            ...$this->values($staged),
            'seenRevision' => $this->choice->grantRevision - 1,
        ])->assertInertiaFlash(PluginRefusals::VALUE_NAME);

        $this->assertReleaseIs($this->choice->releaseId);
        $this->assertTrue(
            Plugin::query()->findOrFail($this->choice->pluginId)->releases()->findOrFail($staged->id)->isStaged(),
        );
    }

    public function test_an_allowed_project_owner_updates_only_to_an_approved_release_with_the_same_access(): void
    {
        $this->allowProjectOwner($this->choice);

        $revision = $this->storedChoice($this->choice)->grant_revision;
        $more = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run'], self::CHECKS);
        $same = $this->approvedImport($this->owner, '1.1.0', ['project.read'], self::CHECKS);
        $staged = $this->stagedImport('3.0.0', ['project.read'], self::CHECKS);

        $this->signIn($this->projectOwner);

        $this->post($this->addressOf($more), [...$this->values($more), 'seenRevision' => $revision]);
        $this->post($this->addressOf($staged), [...$this->values($staged), 'seenRevision' => $revision]);

        $this->assertReleaseIs($this->choice->releaseId);

        $this->post($this->addressOf($same), [...$this->values($same), 'seenRevision' => $revision]);
        $this->assertReleaseIs($same->id);
    }

    public function test_guessed_ids_and_someone_who_may_not_update_change_nothing(): void
    {
        $approved = $this->approvedImport($this->owner, '2.0.0', ['project.read'], self::CHECKS);
        $values = $this->values($approved);
        $guessed = '01jguessedaaaaaaaaaaaaaaaa';

        foreach ([
            [$guessed, $this->choice->projectId, $approved->id],
            [$this->choice->pluginId, $guessed, $approved->id],
            [$this->choice->pluginId, $this->choice->projectId, $guessed],
        ] as $address) {
            $this->post(route('plugins.projects.apply', $address), $values)->assertNotFound();
        }

        $this->signIn($this->projectOwner);
        $this->post($this->addressOf($approved), $values)->assertNotFound();

        $this->signIn($this->newActor());
        $this->post($this->addressOf($approved), $values)->assertNotFound();

        $this->assertReleaseIs($this->choice->releaseId);
    }

    /**
     * Checks which release the project has now.
     */
    private function assertReleaseIs(string $releaseId): void
    {
        $this->assertSame($releaseId, $this->storedChoice($this->choice)->release_id);
    }

    /**
     * What the page sends to update to the release.
     *
     * @param  PluginReleaseResource  $release
     * @return array{digest: string, seenRevision: int}
     */
    private function values(PluginReleaseResource $release): array
    {
        return [
            'digest' => $release->digest,
            'seenRevision' => $this->choice->grantRevision,
        ];
    }

    /**
     * Where the update to the release is sent.
     */
    private function addressOf(PluginReleaseResource $release): string
    {
        return route('plugins.projects.apply', [$this->choice->pluginId, $this->choice->projectId, $release->id]);
    }
}
