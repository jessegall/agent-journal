<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\ApplyPluginRelease\ApplyPluginReleaseCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(ApplyPluginReleaseCommand::class)]
final class ApplyPluginReleaseTest extends PluginPageTestCase
{
    public function test_a_waiting_release_is_approved_only_when_the_project_gets_it_too(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);
        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
        $staged = $this->stagedImport('2.0.0', ['project.read'], self::CHECKS);

        $applyAt = fn (int $seenRevision) => $this->dispatch(new ApplyPluginReleaseCommand(
            $choice->pluginId,
            $choice->id,
            $staged->id,
            UpdateProjectPluginData::new($staged->digest, $seenRevision),
        ));

        $this->assertThrows(static fn () => $applyAt($choice->grantRevision - 1), PluginRefused::class);
        $this->assertTrue($this->releaseOf($choice->pluginId, $staged->id)->isStaged());

        $this->assertSame($staged->id, $applyAt($choice->grantRevision)->releaseId);
        $this->assertTrue($this->releaseOf($choice->pluginId, $staged->id)->isUsable());
    }

    /**
     * The release as it is stored now.
     */
    private function releaseOf(string $pluginId, string $releaseId): PluginRelease
    {
        return Plugin::query()->findOrFail($pluginId)->releases()->findOrFail($releaseId);
    }
}
