<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Mcp\Tools\ApprovePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\IndexPluginSourcesTool;
use Domain\Plugins\Mcp\Tools\ReadPluginReleaseTool;
use Domain\Plugins\Mcp\Tools\StagePluginReleaseTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[Tests(ReadPluginReleaseTool::class)]
#[Tests(StagePluginReleaseTool::class)]
#[Tests(IndexPluginSourcesTool::class)]
#[Tests(ApprovePluginReleaseTool::class)]
#[ToolTest(ReadPluginReleaseTool::class)]
#[ToolTest(StagePluginReleaseTool::class)]
#[ToolTest(IndexPluginSourcesTool::class)]
#[ToolTest(ApprovePluginReleaseTool::class)]
final class PluginReleaseToolsTest extends EngineTestCase
{
    use SeedsAccounts;
    use StagesPluginReleases;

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

    public function test_an_owner_reads_a_list_stages_an_entry_previews_it_and_confirms_its_exact_digest(): void
    {
        $this->owner();
        $this->listHolds([$this->entry()]);
        $this->containerPrintsShippedPackage();

        JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])
            ->assertHasNoErrors()
            ->assertSee(self::COMMIT);

        $entry = $this->entry();

        JournalServer::tool(StagePluginReleaseTool::class, [
            'source' => 'git',
            'location' => $entry['repository'],
            'revision' => $entry['revision'],
            'commit' => $entry['commit'],
        ])->assertHasNoErrors()->assertSee('skills/code-commandments.md');

        $release = Plugin::query()->where('key', 'code-commandments')->firstOrFail()->releases()->firstOrFail();

        $this->assertNull($release->approved_at);

        JournalServer::tool(ReadPluginReleaseTool::class, ['plugin' => $release->plugin_id, 'release' => $release->id])
            ->assertHasNoErrors()
            ->assertSee($release->digest);
        JournalServer::tool(ApprovePluginReleaseTool::class, [
            'plugin' => $release->plugin_id,
            'release' => $release->id,
            'reviewedDigest' => 'sha256:another',
        ])->assertHasErrors();
        JournalServer::tool(ApprovePluginReleaseTool::class, [
            'plugin' => $release->plugin_id,
            'release' => $release->id,
            'reviewedDigest' => $release->digest,
        ])->assertHasNoErrors()->assertSee('approved');
    }

    public function test_a_list_that_redirects_has_an_unknown_field_or_names_no_commit_is_refused(): void
    {
        $this->owner();

        Http::fake([self::LIST => Http::response('', 302, ['Location' => 'https://inner.example/list.json'])]);

        JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])->assertHasErrors();

        $this->listHolds([[...$this->entry(), 'install' => 'sh setup.sh']]);

        JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])->assertHasErrors();

        $this->listHolds([[...$this->entry(), 'commit' => 'main']]);

        JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])->assertHasErrors();
        JournalServer::tool(IndexPluginSourcesTool::class, ['list' => 'http://plugins.example/list.json'])
            ->assertHasErrors();
    }

    public function test_an_agent_can_neither_read_a_list_nor_stage_or_approve_a_release(): void
    {
        $this->listHolds([$this->entry()]);

        $this->asActor($this->agentActor(), function (): void {
            JournalServer::tool(IndexPluginSourcesTool::class, ['list' => self::LIST])->assertHasErrors();
            JournalServer::tool(StagePluginReleaseTool::class, [
                'source' => 'shipped',
                'location' => 'code-commandments',
            ])->assertHasErrors();
        });

        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_a_user_who_does_not_own_the_journal_can_neither_read_nor_approve_a_release(): void
    {
        $this->owner();

        $release = $this->stageShipped();
        $named = ['plugin' => $release->pluginId, 'release' => $release->id];

        $this->asActor($this->newActor(), static function () use ($named, $release): void {
            JournalServer::tool(ReadPluginReleaseTool::class, $named)
                ->assertHasErrors([__('plugins.mcp.tools.read_release.missing')]);
            JournalServer::tool(ApprovePluginReleaseTool::class, [...$named, 'reviewedDigest' => $release->digest])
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

    /**
     * The entry of the list for the shipped package's commit.
     *
     * @return array<string, string>
     */
    private function entry(): array
    {
        return [
            'key' => 'code-commandments',
            'version' => '1.0.0',
            'repository' => 'https://git.example/plugins/code-commandments.git',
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
        Http::fake([self::LIST => Http::response(['format' => 1, 'plugins' => $entries])]);
    }

    /**
     * Lets the Git container print the shipped package as the listed commit's files.
     */
    private function containerPrintsShippedPackage(): void
    {
        $printed = $this->printedShippedPackage();

        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $containers->method('run')->willReturn(new ContainerResult(new Some(0), "{$printed}result\tstaged\n"));
        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
