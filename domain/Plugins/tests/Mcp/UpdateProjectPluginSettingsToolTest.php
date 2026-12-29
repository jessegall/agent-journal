<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginSettingsTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProjectPluginSettingsTool::class)]
final class UpdateProjectPluginSettingsToolTest extends EngineTestCase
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
            'leftOutPaths' => [],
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
