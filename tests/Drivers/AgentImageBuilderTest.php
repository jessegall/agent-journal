<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Override;

#[Tests(AgentImageBuilder::class)]
final class AgentImageBuilderTest extends EngineTestCase
{
    private SeenDocker $docker;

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

    public function test_a_build_fetches_every_locked_file_of_the_machine_s_platform_and_no_other(): void
    {
        $downloads = new SeenDownloads();

        $this->app->instance(LockedFileSource::class, $downloads);

        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $this->app->make(AgentImageBuilder::class)->buildFor($claude);

        $paths = array_keys($downloads->fetched);

        $this->assertContains('node.tar.xz', $paths);
        $this->assertContains('debs/jq_1.6-2.1+deb12u3_arm64.deb', $paths);
        $this->assertContains('npm/tarballs/claude-code-linux-arm64-2.1.348.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-arm64-musl-2.1.348.tgz', $paths);
        $this->assertNotContains('npm/tarballs/claude-code-linux-x64-2.1.348.tgz', $paths);
        $this->assertSame('sha512', $downloads->fetched['npm/tarballs/claude-code-2.1.348.tgz']->algorithm);
        $this->assertSame([$this->docker->builtImages[0]->name()], ['journal-agent-claude']);
    }

    public function test_the_codex_lock_keeps_the_version_its_newest_model_needs(): void
    {
        $lock = File::json(app_path('Drivers/Codex/resources/locks/linux-arm64/package-lock.json'));

        $this->assertTrue(version_compare($lock['packages']['node_modules/@openai/codex']['version'], '0.177.0', '>='));
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
    }
}
