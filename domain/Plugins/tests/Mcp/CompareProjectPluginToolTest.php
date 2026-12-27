<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Plugins\Mcp\Tools\CompareProjectPluginTool;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CompareProjectPluginTool::class)]
final class CompareProjectPluginToolTest extends EngineTestCase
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

    public function test_an_owner_sees_what_a_newer_release_wants_and_a_project_owner_does_not(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run'], [
            'settings' => ['level' => ['type' => 'choice', 'choices' => ['low', 'high'], 'default' => 'low']],
        ]);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $comparison = [
            'plugin' => $choice->pluginId,
            'projectPlugin' => $choice->id,
            'release' => $second->id,
        ];

        $this->asActor($this->owner, static function () use ($comparison, $second): void {
            JournalServer::tool(CompareProjectPluginTool::class, $comparison)
                ->assertHasNoErrors()
                ->assertSee(['checks.run', 'level', $second->digest, '"isGrantExpanded":true']);
        });

        $this->asActor($this->manager, static function () use ($comparison): void {
            JournalServer::tool(CompareProjectPluginTool::class, $comparison)->assertHasErrors();
        });
    }
}
