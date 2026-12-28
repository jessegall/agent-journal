<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Drivers\AgentImageLockReader;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(AgentImageBuilder::class)]
final class AgentImageBuilderTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    private SeenDocker $docker;

    /**
     * The folder this test's images are written in.
     */
    private string $imagesRoot;

    public function test_a_build_folder_nobody_used_for_a_day_goes_and_one_in_use_stays(): void
    {
        $this->assertLeftFoldersGo("{$this->imagesRoot}/claude", 86_400, writtenFile: 'Dockerfile');
    }

    public function test_the_image_of_each_provider_holds_the_shared_files_and_those_of_the_provider(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $image = $builder->imageFor($provider);
            $folder = $image->contextFolder();
            $resources = $provider->files()->resourceFolder();

            $this->assertSame("journal-agent-{$provider->key()}", $image->name());
            $this->assertFileEquals(app_path('Drivers/resources/journal-hook.sh'), "{$folder}/journal-hook.sh");
            $this->assertFileEquals("{$resources}/context-usage.jq", "{$folder}/context-usage.jq");

            if ($provider->key() === 'claude') {
                $this->assertFileEquals("{$resources}/lib/hook-facts.sh", "{$folder}/hook-facts.sh");
            }

            $steps = trim(File::get("{$resources}/Dockerfile"));

            $this->assertStringContainsString($steps, File::get($image->dockerfile()));
        }
    }

    public function test_no_image_installs_php(): void
    {
        $locks = $this->app->make(AgentImageLockReader::class);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            foreach (['linux/amd64', 'linux/arm64'] as $platform) {
                $files = array_column($locks->files($provider, $platform), 'path');

                $this->assertNotEmpty($files);
                $this->assertSame([], array_values(preg_grep('~(?:^|/)(?:lib)?php~', $files)));
            }
        }
    }

    public function test_an_unchanged_image_keeps_its_build_folder(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);
        [$provider, $different] = $this->app->make(AccountProviderRegistry::class)->all();

        $folder = $builder->imageFor($provider)->contextFolder();

        // Nothing is written in it again: what somebody put in a file stands there still.
        File::put("{$folder}/texts.tsv", 'As it was.');
        touch("{$folder}/Dockerfile", 1);
        clearstatcache();

        $this->assertSame($folder, $builder->definition($provider)->recipe->contextFolder());
        $this->assertSame('As it was.', File::get("{$folder}/texts.tsv"));
        $this->assertGreaterThan(1, File::lastModified("{$folder}/Dockerfile"));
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

    public function test_what_a_toolkit_installs_with_apt_comes_over_https(): void
    {
        $builder = $this->app->make(AgentImageBuilder::class);
        $step = "RUN sed -i 's|^URIs: http://|URIs: https://|' /etc/apt/sources.list.d/debian.sources";

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $this->assertStringContainsString($step, File::get($builder->imageFor($provider)->dockerfile()));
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
        $this->assertContains('gh.tar.gz', $paths);
        $this->assertContains('debs/jq_1.6-2.1+deb12u3_arm64.deb', $paths);
        $this->assertContains('npm/tarballs/claude-code-linux-arm64-2.1.357.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-arm64-musl-2.1.357.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-x64-2.1.357.tgz', $paths);
        $this->assertSame('sha512', $downloads->fetched['npm/tarballs/claude-code-2.1.357.tgz']->algorithm);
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

        $this->assertStringContainsString('ln -s /run/journal-docker/docker.sock /var/run/docker.sock', $dockerfile);
        $this->assertStringContainsString('ENV DOCKER_HOST=unix:///var/run/docker.sock', $dockerfile);
    }

    public function test_claude_keeps_no_memory_of_its_own_beside_the_journal_s(): void
    {
        $settings = File::json(app_path('Drivers/Claude/resources/managed-settings.json'));

        $this->assertFalse($settings['autoMemoryEnabled']);
        $this->assertTrue($settings['bashEditDiffEnabled']);
    }

    #[TestWith(['Bash', 'block'])]
    #[TestWith(['Read', 'block'])]
    #[TestWith(['mcp__other__journal', 'block'])]
    #[TestWith(['mcp__journal__messages_create', 'continue'])]
    public function test_a_broken_hook_holds_every_tool_of_claude_but_those_of_the_journal(
        string $tool,
        string $onFailure,
    ): void {
        $settings = File::json(app_path('Drivers/Claude/resources/managed-settings.json'));

        $matching = array_filter(
            $settings['hooks']['PreToolUse'],
            static fn (array $entry): bool => preg_match("/{$entry['matcher']}/", $tool) === 1,
        );

        $this->assertCount(1, $matching);
        $this->assertSame($onFailure, array_first($matching)['hooks'][0]['onFailure'] ?? 'continue');
    }

    public function test_the_codex_lock_keeps_the_version_its_newest_model_needs(): void
    {
        $lock = File::json(app_path('Drivers/Codex/resources/locks/linux-arm64/package-lock.json'));

        $this->assertTrue(version_compare($lock['packages']['node_modules/@openai/codex']['version'], '0.177.0', '>='));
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
