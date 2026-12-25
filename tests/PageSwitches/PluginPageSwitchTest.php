<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Override;
use Tests\Support\Attributes\EveryPageTest;

/**
 * Every page of the plugins, and the page a plugin has in a project, opened from the others.
 */
#[EveryPageTest]
final class PluginPageSwitchTest extends PageSwitchTestCase
{
    use OpensSecondRecords;
    use SeedsPluginPages;

    /**
     * What the plugin has: its releases, the project it is on for and a check of it.
     *
     * @var array<string, string>
     */
    private array $pluginRecords;

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    #[Override]
    protected static function opens(string $address): bool
    {
        return explode('/', $address)[0] === 'plugins' || str_contains($address, '{plugin}');
    }

    #[Override]
    protected function openJournal(string $address): void
    {
        $this->useSignedInOwner();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run', 'dashboard.show'], [
            'manifestVersion' => 2,
            'dashboard' => [
                'title' => 'Words',
                'command' => ['sh', 'tools/dashboard.sh', '{input}'],
            ],
            'checks' => [[
                'id' => 'php',
                'paths' => ['app/**'],
            ]],
        ]);

        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
        $newRelease = $this->stagedImport('2.0.0', ['project.read']);

        $this->pluginRecords = [
            '{inbox}' => $this->chatInProjectOf($choice)->id,
            '{plugin}' => $release->pluginId,
            '{project}' => $choice->projectId,
            '{release}' => $newRelease->id,
            '{run}' => $this->checkRunOf($choice)->id,
        ];
    }

    #[Override]
    protected function recordAt(string $address, array $records): string
    {
        return $this->pluginRecords[strrchr($address, '{')];
    }
}
