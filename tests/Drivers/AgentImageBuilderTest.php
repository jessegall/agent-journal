<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\StagedFile;
use App\Drivers\Exceptions\ImageContextRefused;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

#[Tests(AgentImageBuilder::class)]
final class AgentImageBuilderTest extends EngineTestCase
{
    private SeenDocker $docker;

    /**
     * The folder this test's images are written in.
     */
    private string $imagesRoot;

    public function test_the_image_of_each_provider_holds_the_shared_files_and_those_of_the_provider(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $image = $builder->imageFor($provider);
            $folder = $image->contextFolder();

            $this->assertSame("journal-agent-{$provider->key()}", $image->name());
            $this->assertFileEquals(app_path('Drivers/resources/journal-hook.sh'), "{$folder}/journal-hook.sh");
            $this->assertFileEquals("{$provider->resourceFolder()}/context-usage.jq", "{$folder}/context-usage.jq");

            $steps = trim(File::get("{$provider->resourceFolder()}/Dockerfile"));

            $this->assertStringContainsString($steps, File::get($image->dockerfile()));
        }
    }

    public function test_an_unchanged_image_keeps_its_build_folder(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);
        [$provider, $different] = $this->app->make(AccountProviderRegistry::class)->all();

        $folder = $builder->imageFor($provider)->contextFolder();

        $this->assertSame($folder, $builder->imageFor($provider)->contextFolder());
        $this->assertNotSame($folder, $builder->imageFor($different)->contextFolder());
    }

    public function test_the_recipe_starts_from_the_locked_base_and_fetches_nothing_by_a_floating_version(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $dockerfile = File::get($builder->imageFor($provider)->dockerfile());
            $base = trim(File::get(app_path('Drivers/resources/locks/linux-arm64/base.ref')));

            $this->assertStringContainsString("FROM {$base}", $dockerfile);
            $this->assertStringNotContainsString('apt-get update', $dockerfile);
            $this->assertStringNotContainsString('npm install', $dockerfile);
            $this->assertStringContainsString('npm ci --offline', $dockerfile);
        }
    }

    public function test_a_build_fetches_every_locked_file_of_the_machine_s_platform_only(): void
    {
        $downloads = new SeenFileSource();

        $this->app->instance(LockedFileSource::class, $downloads);

        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $builder = $this->app->make(AgentImageBuilder::class);

        $builder->prepare($claude, $builder->definition($claude));

        $paths = array_keys($downloads->fetched);

        $this->assertContains('node.tar.xz', $paths);
        $this->assertContains('debs/jq_1.6-2.1+deb12u3_arm64.deb', $paths);
        $this->assertContains('npm/tarballs/claude-code-linux-arm64-2.1.348.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-arm64-musl-2.1.348.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-x64-2.1.348.tgz', $paths);
        $this->assertSame('sha512', $downloads->fetched['npm/tarballs/claude-code-2.1.348.tgz']->algorithm);
    }

    public function test_every_agent_gets_the_docker_client_compose_buildx_and_make(): void
    {
        $downloads = new SeenFileSource();

        $this->app->instance(LockedFileSource::class, $downloads);

        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $builder = $this->app->make(AgentImageBuilder::class);

        $builder->prepare($claude, $builder->definition($claude));

        $paths = array_keys($downloads->fetched);

        $this->assertContains('debs/docker-ce-cli_29.10.2-1~debian.12~bookworm_arm64.deb', $paths);
        $this->assertContains('debs/docker-compose-plugin_5.8.1-1~debian.12~bookworm_arm64.deb', $paths);
        $this->assertContains('debs/docker-buildx-plugin_0.39.1-1~debian.12~bookworm_arm64.deb', $paths);
        $this->assertContains('debs/make_4.3-4.1_arm64.deb', $paths);

        $dockerfile = File::get($builder->imageFor($claude)->dockerfile());

        $this->assertStringContainsString('ln -s /run/project-docker/docker.sock /var/run/docker.sock', $dockerfile);
        $this->assertStringContainsString('ENV DOCKER_HOST=unix:///var/run/docker.sock', $dockerfile);
    }

    public function test_claude_keeps_no_memory_of_its_own_beside_the_journal_s(): void
    {
        $settings = File::json(app_path('Drivers/Claude/resources/managed-settings.json'));

        $this->assertFalse($settings['autoMemoryEnabled']);
    }

    public function test_the_codex_lock_keeps_the_version_its_newest_model_needs(): void
    {
        $lock = File::json(app_path('Drivers/Codex/resources/locks/linux-arm64/package-lock.json'));

        $this->assertTrue(version_compare($lock['packages']['node_modules/@openai/codex']['version'], '0.177.0', '>='));
    }

    public function test_an_assembled_image_copies_only_its_sources_and_links_only_the_named_programs(): void
    {
        $image = $this->app->make(AgentImageBuilder::class)->assembledImage(
            'journal-final-1',
            $this->source('provider', '/'),
            [
                $this->source('search', '/opt/programs/search-tools'),
                $this->source('python', '/opt/programs/python-runtime'),
            ],
            [
                'rg' => '/opt/programs/search-tools/bin/rg',
                'python3' => '/opt/programs/python-runtime/bin/python3',
            ],
            [
                'bash',
                'git',
            ],
        );

        $dockerfile = File::get($image->dockerfile());

        $this->assertStringContainsString("FROM ref-search AS part0\nFROM ref-python AS part1\nFROM ref-provider\n", $dockerfile);
        $this->assertStringContainsString('COPY --from=part0 /opt/programs/search-tools/ /opt/programs/search-tools/', $dockerfile);
        $this->assertStringContainsString(' && ln -s /opt/programs/search-tools/bin/rg /opt/exports/rg', $dockerfile);
        $this->assertStringContainsString('ENV PATH=$PATH:/opt/exports', $dockerfile);
        $this->assertStringEndsWith("USER agent\nWORKDIR /home/agent\n", $dockerfile);
        $this->assertStringNotContainsString('/bin/ /', $dockerfile);
    }

    public function test_an_assembled_image_without_sources_is_the_provider_image_as_it_is(): void
    {
        $image = $this->app->make(AgentImageBuilder::class)->assembledImage('journal-final-2', $this->source('provider', '/'), [], [], []);

        $this->assertSame("FROM ref-provider\nUSER agent\nWORKDIR /home/agent\n", File::get($image->dockerfile()));
    }

    #[DataProvider('refusedExports')]
    public function test_an_export_that_cannot_be_offered_is_refused(string $alias, string $path): void
    {
        $search = $this->source('search', '/opt/programs/search-tools');

        $this->assertThrows(
            fn () => $this->app->make(AgentImageBuilder::class)->assembledImage('journal-final-3', $this->source('provider', '/'), [$search], [
                'fd' => '/opt/programs/search-tools/bin/fd',
                $alias => $path,
            ], ['git']),
            ImageContextRefused::class,
        );
    }

    /**
     * Exports the builder refuses: a reserved name, a base command, a sibling of another case, one outside the parts,
     * a whole bin folder and one that escapes its root.
     *
     * @return array<string, array{string, string}>
     */
    public static function refusedExports(): array
    {
        return [
            'reserved' => [
                'journal-hook',
                '/opt/programs/search-tools/bin/x',
            ],
            'base command' => [
                'git',
                '/opt/programs/search-tools/bin/git',
            ],
            'sibling' => [
                'FD',
                '/opt/programs/search-tools/bin/fd',
            ],
            'outside the parts' => [
                'sh',
                '/usr/bin/sh',
            ],
            'whole bin' => [
                'all',
                '/opt/programs/search-tools/bin',
            ],
            'climbing out' => [
                'up',
                '/opt/programs/search-tools/../../etc/passwd',
            ],
            'not a plain name' => [
                'rg;rm',
                '/opt/programs/search-tools/bin/rg',
            ],
        ];
    }

    public function test_a_staged_file_keeps_its_mode_and_its_bytes(): void
    {
        $source = $this->sourceFile('rg', 'the program');

        $image = $this->app->make(AgentImageBuilder::class)->installImage('journal-step-1', "FROM scratch\nCOPY rg /opt/rg\n", [
            StagedFile::from([
                'source' => $source,
                'destination' => 'rg',
                'mode' => '0755',
                'digest' => hash('sha256', 'the program'),
            ]),
        ]);

        $copied = "{$image->contextFolder()}/rg";

        $this->assertSame('the program', File::get($copied));
        $this->assertSame('0755', File::chmod($copied));
    }

    #[DataProvider('refusedFiles')]
    public function test_a_file_kept_out_of_a_context_is_refused_and_nothing_is_left_staged(
        string $destination,
        string $mode,
        bool $isLink,
        bool $isChanged,
    ): void {
        $source = $this->sourceFile('fd', 'bytes');

        if ($isLink) {
            $link = dirname($source).'/fd-link';

            File::delete($link);

            File::link($source, $link);

            $source = $link;
        }

        $digest = $isChanged ? hash('sha256', 'other bytes') : hash('sha256', 'bytes');

        $files = [
            StagedFile::from([
                'source' => $this->sourceFile('rg', 'rg'),
                'destination' => 'rg',
                'mode' => '0755',
                'digest' => hash('sha256', 'rg'),
            ]),
            StagedFile::from([
                'source' => $source,
                'destination' => $destination,
                'mode' => $mode,
                'digest' => $digest,
            ]),
        ];

        $this->assertThrows(fn () => $this->app->make(AgentImageBuilder::class)->installImage('journal-step-2', 'FROM scratch', $files), ImageContextRefused::class);
        $this->assertSame([], File::directories("{$this->imagesRoot}/staging"));
    }

    /**
     * Files the builder refuses: a link, one that escapes its root, an absolute path, a second rg, a mode that is neither
     * readable nor runnable, and bytes that changed.
     *
     * @return array<string, array{string, string, bool, bool}>
     */
    public static function refusedFiles(): array
    {
        return [
            'link' => [
                'fd',
                '0755',
                true,
                false,
            ],
            'climbing out' => [
                '../fd',
                '0755',
                false,
                false,
            ],
            'absolute' => [
                '/fd',
                '0755',
                false,
                false,
            ],
            'duplicate' => [
                'rg',
                '0755',
                false,
                false,
            ],
            'mode' => [
                'fd',
                '0777',
                false,
                false,
            ],
            'changed bytes' => [
                'fd',
                '0755',
                false,
                true,
            ],
        ];
    }

    /**
     * A checked part, its reference named after it.
     */
    private function source(string $name, string $folder): SourceImage
    {
        return SourceImage::from([
            'key' => hash('sha256', $name),
            'reference' => "ref-{$name}",
            'folder' => $folder,
            'digest' => "sha256:{$name}",
        ]);
    }

    /**
     * A file on this machine with the bytes, for a context to take.
     */
    private function sourceFile(string $name, string $bytes): string
    {
        $path = storage_path("framework/testing/image-sources/{$name}");

        File::ensureDirectoryExists(dirname($path));

        File::put($path, $bytes);

        return $path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);

        $this->imagesRoot = storage_path('framework/testing/agent-images-'.Str::ulid());

        config(['journal.docker.agent_images_root' => $this->imagesRoot]);

        File::ensureDirectoryExists("{$this->imagesRoot}/staging");

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->imagesRoot));
    }
}
