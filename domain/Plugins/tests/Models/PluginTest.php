<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Models;

use App\Engine\Domains\Exceptions\ChildModelReadRefused;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(Plugin::class)]
final class PluginTest extends EngineTestCase
{
    #[WritesRecords('a release that was staged before, which takes a repository to fetch')]
    public function test_a_release_and_a_project_choice_are_read_through_their_plugin_and_start_off(): void
    {
        $owner = $this->actor();
        $pluginId = (string) Str::ulid();
        $releaseId = (string) Str::ulid();
        $now = now();

        DB::table('plugins')->insert([
            'id' => $pluginId,
            'actor_id' => $owner->actorId(),
            'key' => 'line-counter',
            'source' => 'https://example.com/line-counter.git',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('plugin_releases')->insert([
            'id' => $releaseId,
            'plugin_id' => $pluginId,
            'version' => '1.0.0',
            'manifest_version' => 1,
            'protocol_version' => 1,
            'digest' => 'sha256:abc',
            'manifest' => '{}',
            'capabilities' => '[]',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('project_plugins')->insert([
            'id' => (string) Str::ulid(),
            'plugin_id' => $pluginId,
            'release_id' => $releaseId,
            'project_id' => (string) Str::ulid(),
            'checkout_id' => (string) Str::ulid(),
            'state' => 'off',
            'settings' => '{}',
            'permissions' => '[]',
            'eligible_paths' => '[]',
            'previous_settings' => '{}',
            'previous_permissions' => '[]',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $plugin = Plugin::query()->findOrFail($pluginId);
        $choice = $plugin->projectPlugins()->firstOrFail();

        $this->assertSame('1.0.0', $plugin->releases()->firstOrFail()->version);
        $this->assertSame(ProjectPluginState::Off, $choice->state);
        $this->assertSame($releaseId, $choice->release()->firstOrFail()->id);
        $this->assertThrows(static fn () => ProjectPlugin::query(), ChildModelReadRefused::class);
        $this->assertThrows(static fn () => PluginRelease::query(), ChildModelReadRefused::class);
    }
}
