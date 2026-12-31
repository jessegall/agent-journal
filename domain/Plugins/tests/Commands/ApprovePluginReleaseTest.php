<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ApprovePluginReleaseCommand::class)]
final class ApprovePluginReleaseTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string DIGEST = 'sha256:reviewed';

    public function test_an_owner_approves_the_exact_copy_they_reviewed_once(): void
    {
        $owner = $this->actingOwner();

        [$pluginId, $releaseId] = $this->stagedRelease($owner->actorId());

        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, 'sha256:other')),
            PluginRefused::class,
        );

        $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST));

        $approved = Plugin::query()->findOrFail($pluginId)->releases()->firstOrFail();

        $this->assertNotNull($approved->approved_at);

        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST)),
            PluginRefused::class,
        );
    }

    public function test_an_agent_or_a_user_who_is_no_owner_cannot_approve(): void
    {
        $user = $this->actor();

        [$pluginId, $releaseId] = $this->stagedRelease($user->actorId());

        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST)),
            PluginRefused::class,
        );

        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(
                new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST),
            )),
            PluginRefused::class,
        );

        $this->assertNull(Plugin::query()->findOrFail($pluginId)->releases()->firstOrFail()->approved_at);
    }

    /**
     * A plugin with one staged release that is not approved yet.
     *
     * @param  string  $ownerId
     * @return array{string, string}
     */
    #[WritesRecords('a release that was staged before, which takes a repository to fetch')]
    private function stagedRelease(string $ownerId): array
    {
        $pluginId = (string) Str::ulid();
        $releaseId = (string) Str::ulid();
        $now = now();

        DB::table('plugins')->insert([
            'id' => $pluginId,
            'actor_id' => $ownerId,
            'key' => 'line-counter',
            'source' => 'built-in',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('plugin_releases')->insert([
            'id' => $releaseId,
            'plugin_id' => $pluginId,
            'version' => '1.0.0',
            'manifest_version' => 1,
            'protocol_version' => 1,
            'digest' => self::DIGEST,
            'manifest' => '{}',
            'capabilities' => '[]',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$pluginId, $releaseId];
    }
}
