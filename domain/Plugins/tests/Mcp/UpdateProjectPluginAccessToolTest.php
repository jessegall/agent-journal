<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Plugins\Mcp\Tools\CompareProjectPluginTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginAccessTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginTool;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProjectPluginAccessTool::class)]
final class UpdateProjectPluginAccessToolTest extends EngineTestCase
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

    public function test_a_project_owner_compares_and_updates_only_once_an_owner_of_the_journal_allows_it(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read']);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);
        $comparison = [
            'plugin' => $choice->pluginId,
            'projectPlugin' => $choice->id,
            'release' => $second->id,
        ];

        $this->asActor($this->manager, static function () use ($comparison, $choice): void {
            JournalServer::tool(CompareProjectPluginTool::class, $comparison)->assertHasErrors();
            JournalServer::tool(UpdateProjectPluginAccessTool::class, [
                'plugin' => $choice->pluginId,
                'projectPlugin' => $choice->id,
                'managersMayUpdate' => true,
                'seenRevision' => $choice->grantRevision,
            ])->assertHasErrors();
        });

        $this->asActor($this->owner, static function () use ($choice): void {
            JournalServer::tool(UpdateProjectPluginAccessTool::class, [
                'plugin' => $choice->pluginId,
                'projectPlugin' => $choice->id,
                'managersMayUpdate' => true,
                'seenRevision' => $choice->grantRevision,
            ])->assertHasNoErrors();
        });

        $this->asActor($this->manager, static function () use ($comparison, $choice, $second): void {
            JournalServer::tool(CompareProjectPluginTool::class, $comparison)
                ->assertHasNoErrors()
                ->assertSee('"isGrantExpanded":false');
            JournalServer::tool(UpdateProjectPluginTool::class, [
                ...$comparison,
                'reviewedDigest' => $second->digest,
                'seenRevision' => $choice->grantRevision + 1,
            ])->assertHasNoErrors();
        });
    }
}
