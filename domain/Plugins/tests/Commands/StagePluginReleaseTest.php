<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\PluginReleasePreviewData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Tests\Support\ListsIncludedPlugins;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StagePluginReleaseCommand::class)]
final class StagePluginReleaseTest extends EngineTestCase
{
    use ListsIncludedPlugins;
    use SeedsAccounts;
    use StagesPluginReleases;

    /**
     * The repository the Git source names.
     */
    private const string REPOSITORY = 'https://git.example/plugins/line-counter.git';

    /**
     * The commit the owner approves.
     */
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private string $root;

    private Filesystem $disk;

    private string $printed = '';

    /**
     * @var list<array{EnvironmentVariableBag, list<mixed>}>
     */
    private array $containerCalls = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->disk = new Filesystem();
        $this->root = sys_get_temp_dir().'/plugin-sources-'.Str::random(8);

        config([
            'plugins.releases_folder' => "{$this->root}/releases",
            'plugins.imports_folder' => "{$this->root}/imports",
        ]);

        $owner = $this->actingOwner();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->disk->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_owner_stages_the_shipped_package_once_off_and_approves_only_that_exact_copy(): void
    {
        $staged = $this->stageLineCounter();
        $again = $this->stageLineCounter();

        $plugin = Plugin::query()->where('key', 'line-counter')->firstOrFail();

        $this->assertSame($staged->id, $again->id);
        $this->assertSame(1, $plugin->releases()->count());
        $this->assertSame(0, $plugin->projectPlugins()->where('state', ProjectPluginState::On)->count());

        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginReleaseCommand($plugin->id, $staged->id, 'sha256:other')),
            PluginRefused::class,
        );

        $approved = $this->dispatch(new ApprovePluginReleaseCommand($plugin->id, $staged->id, $staged->digest));

        $this->assertSame(PluginReleaseStatus::Approved, PluginReleasePreviewData::from($approved)->status);
    }

    public function test_a_folder_a_git_commit_and_an_included_plugin_with_the_same_files_preview_the_same(): void
    {
        $this->includes();

        $this->containerPrints($this->printedLineCounter()."result\tstaged\n");

        $included = $this->stage(StagePluginReleaseData::new(PluginSourceType::Shipped, 'line-counter'));
        $shipped = PluginReleasePreviewData::from($this->stageLineCounter());

        $this->disk->copyDirectory(base_path(self::FIXTURE_FOLDER), "{$this->root}/imports/copied");

        $folder = $this->stage(StagePluginReleaseData::new(PluginSourceType::Folder, 'copied'));

        $this->containerPrints($this->printedLineCounter()."result\tstaged\n");

        $git = $this->stage($this->gitSource('v1.0.0'));

        $this->assertSame($shipped->digest, $included->digest);

        foreach ([$folder, $git] as $preview) {
            $this->assertSame($shipped->digest, $preview->digest);
            $this->assertSame($shipped->files, $preview->files);
            $this->assertSame($shipped->permissions, $preview->permissions);
            $this->assertSame(PluginReleaseStatus::Staged, $preview->status);
        }

        $package = PluginPackage::of(base_path(self::FIXTURE_FOLDER), $this->disk);

        $this->assertSame($package->digest($this->disk), $shipped->digest);
        $this->assertContains('skills/line-counter.md', $shipped->files);
    }

    public function test_a_release_is_not_recorded_when_its_files_cannot_be_kept(): void
    {
        $disk = $this->createPartialMock(Filesystem::class, ['moveDirectory']);

        $disk->method('moveDirectory')->willReturn(false);

        $this->app->instance(Filesystem::class, $disk);

        $this->assertThrows(fn () => $this->stageLineCounter(), RuntimeException::class);

        $this->assertFalse(Plugin::query()->named('line-counter')->exists());
        $this->assertSame([], $this->disk->directories("{$this->root}/releases/staging"));
    }

    public function test_a_plugin_whose_tool_has_the_name_of_a_journal_tool_is_refused_from_every_source(): void
    {
        $folder = "{$this->root}/imports/projects";

        $this->disk->ensureDirectoryExists($folder);

        $manifest = json_encode([
            'key' => 'projects',
            'name' => 'Projects',
            'version' => '1.0.0',
            'manifestVersion' => 2,
            'protocolVersion' => 1,
            'permissions' => ['tools.run'],
            'tools' => [[
                'id' => 'create',
                'title' => 'Create a project',
                'description' => 'Creates a project.',
                'input' => ['type' => 'object'],
                'runs' => 'now',
                'command' => ['echo', 'done'],
            ]],
        ], JSON_THROW_ON_ERROR);

        $this->disk->put("{$folder}/".PluginPackage::MANIFEST, $manifest);

        $file = implode("\t", ['file', PluginPackage::MANIFEST, base64_encode($manifest)]);

        $this->containerPrints("commit\t".self::COMMIT."\n{$file}\nresult\tstaged\n");

        foreach ([
            StagePluginReleaseData::new(PluginSourceType::Folder, 'projects'),
            $this->gitSource('v1.0.0'),
        ] as $source) {
            $this->assertThrows(
                fn () => $this->stage($source),
                PluginRefused::class,
                PluginRefused::invalidTool('create')->getMessage(),
            );
        }
    }

    public function test_a_git_source_is_fetched_without_a_login_or_a_mount_and_its_exact_commit_is_kept(): void
    {
        $this->containerPrints($this->printedLineCounter()."result\tstaged\n");

        $preview = $this->stage($this->gitSource('v1.0.0'));

        [$environment, $mounts] = $this->containerCalls[0];

        $this->assertSame([], $mounts);
        $this->assertSame(self::COMMIT, $environment->valueOf('COMMIT')->get());
        $this->assertSame('v1.0.0', $environment->valueOf('REVISION')->get());
        $this->assertFalse($environment->has('LOGIN_TOKEN'));
        $this->assertFalse($environment->has('LOGIN_URL'));
        $this->assertSame(self::COMMIT, $preview->source->commit->get());
        $this->assertSame(PluginSourceType::Git, $preview->source->type);
    }

    public function test_a_branch_without_a_commit_is_pinned_to_the_commit_it_points_at(): void
    {
        $this->containerPrints($this->printedLineCounter()."result\tstaged\n");

        $preview = $this->stage(StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY, 'main'));

        $this->assertSame('', $this->containerCalls[0][0]->valueOf('COMMIT')->get());
        $this->assertSame(self::COMMIT, $preview->source->commit->get());
        $this->assertSame('main', $preview->source->revision->get());
    }

    public function test_a_moved_tag_an_address_with_a_login_and_a_link_in_a_repository_are_refused(): void
    {
        $this->containerPrints("result\tmoved\n");

        $this->assertRefused($this->gitSource('v1'));

        $this->containerPrints("result\trefused\tnot-a-file\tskills/line-counter.md\n");

        $this->assertRefused($this->gitSource('v1'));

        $this->containerPrints("result\tstaged\n");

        $this->containerCalls = [];

        $this->assertRefused(StagePluginReleaseData::new(
            PluginSourceType::Git,
            'https://user:token@git.example/plugins.git',
            'v1',
            self::COMMIT,
        ));

        $this->assertRefused(
            StagePluginReleaseData::new(PluginSourceType::Git, 'file:///srv/plugins', 'v1', self::COMMIT),
        );

        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY));
        $this->assertSame([], $this->containerCalls);
        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_a_folder_outside_the_imports_folder_or_with_a_link_and_an_unknown_package_are_refused(): void
    {
        $this->disk->copyDirectory(base_path(self::FIXTURE_FOLDER), "{$this->root}/imports/linked");
        $this->disk->delete("{$this->root}/imports/linked/rules/rules.json");
        $this->disk->link('/etc/hostname', "{$this->root}/imports/linked/rules/rules.json");

        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Folder, 'linked'));
        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Folder, '../releases'));
        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Folder, 'absent'));

        $this->includes([]);

        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Shipped, '../line-counter'));
        $this->assertRefused(StagePluginReleaseData::new(PluginSourceType::Shipped, 'absent'));
        $this->assertSame([], $this->disk->directories("{$this->root}/releases/staging"));
        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_an_actor_who_is_no_owner_stages_nothing(): void
    {
        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->stageLineCounter()),
            PluginRefused::class,
        );

        $this->assertSame(0, Plugin::query()->count());
    }

    /**
     * The preview of the release staged from the source.
     */
    private function stage(StagePluginReleaseData $source): PluginReleasePreviewData
    {
        return PluginReleasePreviewData::from($this->dispatch(new StagePluginReleaseCommand($source)));
    }

    /**
     * Asserts that staging from the source is refused.
     */
    private function assertRefused(StagePluginReleaseData $source): void
    {
        $this->assertThrows(fn () => $this->dispatch(new StagePluginReleaseCommand($source)), PluginRefused::class);
    }

    /**
     * The Git source of the repository's approved commit by the tag.
     */
    private function gitSource(string $tag): StagePluginReleaseData
    {
        return StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY, $tag, self::COMMIT);
    }

    /**
     * Lets every container print the output, and keeps the environment and mounts of each.
     */
    private function containerPrints(string $output): void
    {
        $this->printed = $output;

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback($this->resultOf(...));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * What a container printed, its environment and mounts kept.
     */
    private function resultOf(ShortLivedContainer $container): ContainerResult
    {
        $this->containerCalls[] = [$container->start->environment, $container->start->mounts];

        return new ContainerResult(new Some(0), $this->printed);
    }
}
