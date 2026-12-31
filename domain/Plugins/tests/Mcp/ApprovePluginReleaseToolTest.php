<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Mcp\Tools\ApprovePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\IndexPluginSourcesTool;
use Domain\Plugins\Mcp\Tools\StagePluginReleaseTool;
use Domain\Plugins\Models\Plugin;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(ApprovePluginReleaseTool::class)]
final class ApprovePluginReleaseToolTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The address of the list.
     */
    private const string LIST = 'https://plugins.example/list.json';

    /**
     * The commit the list pins.
     */
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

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

    public function test_an_agent_can_neither_read_a_list_nor_stage_or_approve_a_release(): void
    {
        $this->listHolds([$this->entry()]);

        $this->asActor($this->agentActor(), function (): void {
            JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])->assertHasErrors();

            JournalServer::tool(StagePluginReleaseTool::class, [
                'source' => 'shipped',
                'location' => 'line-counter',
            ])->assertHasErrors();
        });

        $this->assertSame(0, Plugin::query()->count());
    }

    /**
     * The entry of the list for the shipped package's commit.
     *
     * @return array<string, string>
     */
    private function entry(): array
    {
        return [
            'key' => 'line-counter',
            'version' => '1.0.0',
            'repository' => 'https://git.example/plugins/line-counter.git',
            'revision' => 'v1.0.0',
            'commit' => self::COMMIT,
        ];
    }

    /**
     * Lets the list's address answer with the entries.
     *
     * @param  list<array<string, string>>  $entries
     */
    private function listHolds(array $entries): void
    {
        Http::fake([self::LIST => Http::response([
            'format' => 1,
            'plugins' => $entries,
        ])]);
    }
}
