<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(StagePluginReleaseTool::class)]
final class StagePluginReleaseToolTest extends EngineTestCase
{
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
        ])->assertHasNoErrors()->assertSee('skills/line-counter.md');

        $release = Plugin::query()->where('key', 'line-counter')->firstOrFail()->releases()->firstOrFail();

        $this->assertNull($release->approved_at);

        JournalServer::tool(ReadPluginReleaseTool::class, [
            'plugin' => $release->plugin_id,
            'release' => $release->id,
        ])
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

    /**
     * Lets the Git container print the shipped package as the listed commit's files.
     */
    private function containerPrintsShippedPackage(): void
    {
        $printed = $this->printedLineCounter();

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturn(new ContainerResult(new Some(0), "{$printed}result\tstaged\n"));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
