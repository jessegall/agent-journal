<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Plugins\Mcp\Tools\CompareProjectPluginTool;
use Domain\Plugins\Mcp\Tools\RestoreProjectPluginTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginAccessTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginSettingsTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[Tests(UpdateProjectPluginTool::class)]
#[Tests(CompareProjectPluginTool::class)]
#[Tests(RestoreProjectPluginTool::class)]
#[ToolTest(UpdateProjectPluginTool::class)]
#[ToolTest(RestoreProjectPluginTool::class)]
#[ToolTest(CompareProjectPluginTool::class)]
#[Tests(UpdateProjectPluginAccessTool::class)]
#[ToolTest(UpdateProjectPluginAccessTool::class)]
#[ToolTest(UpdateProjectPluginSettingsTool::class)]
final class ProjectPluginToolsTest extends EngineTestCase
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

    public function test_an_owner_compares_the_releases_then_applies_the_update_on_the_revision_read(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run'], [
            'settings' => ['level' => ['type' => 'choice', 'choices' => ['low', 'high'], 'default' => 'low']],
        ]);
        $choice = $this->switchedOn($this->owner, $first, self::PROJECT);

        $this->asActor($this->owner, function () use ($choice, $second): void {
            JournalServer::tool(CompareProjectPluginTool::class, [
                'plugin' => $choice->pluginId,
                'projectPlugin' => $choice->id,
                'release' => $second->id,
            ])->assertHasNoErrors()->assertSee(['checks.run', 'level', $second->digest, '"isGrantExpanded":true']);
            JournalServer::tool(UpdateProjectPluginTool::class, [
                'plugin' => $choice->pluginId,
                'projectPlugin' => $choice->id,
                'release' => $second->id,
                'reviewedDigest' => $second->digest,
                'seenRevision' => $choice->grantRevision,
            ])->assertHasNoErrors();
        });

        $stored = Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);

        $this->assertSame($second->id, $stored->release_id);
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

    public function test_an_owner_sets_the_settings_and_a_value_the_release_does_not_accept_is_refused(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], [
            'settings' => ['level' => ['type' => 'choice', 'choices' => ['low', 'high'], 'default' => 'low']],
        ]);
        $choice = $this->switchedOn($this->owner, $release, self::PROJECT);
        $settings = [
            'plugin' => $choice->pluginId,
            'projectPlugin' => $choice->id,
            'eligiblePaths' => ['src/**'],
            'checkRuns' => 'after_edits',
            'seenRevision' => $choice->grantRevision,
        ];

        $tooHigh = [...$settings, 'settings' => ['level' => 'max']];
        $high = [...$settings, 'settings' => ['level' => 'high']];

        $this->asActor($this->owner, static function () use ($tooHigh, $high): void {
            JournalServer::tool(UpdateProjectPluginSettingsTool::class, $tooHigh)->assertHasErrors();
            JournalServer::tool(UpdateProjectPluginSettingsTool::class, $high)->assertHasNoErrors();
        });

        $this->asActor($this->manager, static function () use ($high, $choice): void {
            JournalServer::tool(UpdateProjectPluginSettingsTool::class, [
                ...$high,
                'seenRevision' => $choice->grantRevision + 1,
            ])->assertHasErrors([__('core.policy.unavailable')]);
        });

        $stored = Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);

        $this->assertSame(['level' => 'high'], $stored->settings);
        $this->assertSame(['src/**'], $stored->eligible_paths);
    }
}
