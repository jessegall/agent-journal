<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Http\Controllers\ApprovePluginReleaseController;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ApprovePluginReleaseController::class)]
final class ApprovePluginReleaseControllerTest extends PluginPageTestCase
{
    public function test_an_owner_approves_the_copy_on_the_page_and_goes_to_the_plugin(): void
    {
        $staged = $this->stagedImport('1.0.0');

        $this->post(self::addressOf($staged), ['digest' => $staged->digest])
            ->assertRedirect(route('plugins.show', $staged->pluginId));

        $this->assertTrue($this->stored($staged)->isUsable());
    }

    public function test_another_copy_than_the_reviewed_one_is_not_approved(): void
    {
        $staged = $this->stagedImport('1.0.0');

        $this->post(self::addressOf($staged), ['digest' => 'sha256:'.str_repeat('0', 64)])->assertRedirect();

        $this->assertTrue($this->stored($staged)->isStaged());
    }

    public function test_a_guessed_release_and_someone_who_does_not_own_the_journal_approve_nothing(): void
    {
        $staged = $this->stagedImport('1.0.0');

        $this->post("/plugins/{$staged->pluginId}/releases/01jguessedaaaaaaaaaaaaaaaa", ['digest' => 'x'])
            ->assertNotFound();

        $this->signIn($this->newActor());
        $this->post(self::addressOf($staged), ['digest' => $staged->digest])->assertNotFound();

        $this->assertTrue($this->stored($staged)->isStaged());
    }

    /**
     * The release as it is stored now.
     */
    private function stored(PluginReleaseResource $release): PluginRelease
    {
        return Plugin::query()->findOrFail($release->pluginId)->releases()->findOrFail($release->id);
    }

    /**
     * Where the approval of the release is sent.
     */
    private static function addressOf(PluginReleaseResource $release): string
    {
        return route('plugins.releases.approve', [$release->pluginId, $release->id]);
    }
}
