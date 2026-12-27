<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Plugins\Mcp\Tools\RestoreProjectPluginTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RestoreProjectPluginTool::class)]
final class RestoreProjectPluginToolTest extends EngineTestCase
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

    public function test_an_owner_restores_the_earlier_release_and_a_project_owner_cannot(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);
        $restore = [
            'plugin' => $choice->pluginId,
            'projectPlugin' => $choice->id,
            'seenRevision' => $choice->grantRevision + 1,
        ];

        $this->asActor($this->owner, static function () use ($choice, $second): void {
            JournalServer::tool(UpdateProjectPluginTool::class, [
                'plugin' => $choice->pluginId,
                'projectPlugin' => $choice->id,
                'release' => $second->id,
                'reviewedDigest' => $second->digest,
                'seenRevision' => $choice->grantRevision,
            ])->assertHasNoErrors();
        });

        $this->asActor($this->manager, static function () use ($restore): void {
            JournalServer::tool(RestoreProjectPluginTool::class, $restore)->assertHasErrors();
        });

        $this->asActor($this->owner, static function () use ($restore): void {
            JournalServer::tool(RestoreProjectPluginTool::class, $restore)->assertHasNoErrors();
        });

        $stored = Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);

        $this->assertSame($first->id, $stored->release_id);
    }
}
