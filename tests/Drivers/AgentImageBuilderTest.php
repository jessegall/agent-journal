<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;

#[Tests(AgentImageBuilder::class)]
final class AgentImageBuilderTest extends EngineTestCase
{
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
}
