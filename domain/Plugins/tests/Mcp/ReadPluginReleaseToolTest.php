<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Mcp\JournalServer;
use Domain\Plugins\Mcp\Tools\ApprovePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\ReadPluginReleaseTool;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(ReadPluginReleaseTool::class)]
final class ReadPluginReleaseToolTest extends EngineTestCase
{
    use StagesPluginReleases;

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/plugin-tools-'.Str::random(8);

        config(['plugins.releases_folder' => "{$this->root}/releases"]);

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'plugins.example' => ['93.184.215.14'],
            'inner.example' => ['10.0.0.1'],
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_user_who_does_not_own_the_journal_can_neither_read_nor_approve_a_release(): void
    {
        $this->owner();

        $release = $this->stageLineCounter();

        $named = [
            'plugin' => $release->pluginId,
            'release' => $release->id,
        ];

        $this->asActor($this->newActor(), static function () use ($named, $release): void {
            JournalServer::tool(ReadPluginReleaseTool::class, $named)
                ->assertHasErrors([__('plugins.mcp.tools.read_release.missing')]);

            JournalServer::tool(ApprovePluginReleaseTool::class, [
                ...$named,
                'reviewedDigest' => $release->digest,
            ])
                ->assertHasErrors([__('plugins.refused.owner_only')]);
        });

        JournalServer::tool(ReadPluginReleaseTool::class, $named)->assertHasNoErrors();
    }

    /**
     * Signs in a user who owns the journal.
     */
    private function owner(): void
    {
        $owner = $this->actingOwner();
    }
}
