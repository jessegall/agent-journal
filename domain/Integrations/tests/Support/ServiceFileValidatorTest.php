<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\ReleaseValidatorReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Support\IntegrationManifestReader;
use Domain\Integrations\Support\ServiceFileValidator;
use Illuminate\Filesystem\Filesystem;

#[Tests(ServiceFileValidator::class)]
final class ServiceFileValidatorTest extends EngineTestCase
{
    public function test_the_shipped_service_files_pass_and_a_broken_one_is_a_fault_of_the_release(): void
    {
        $this->assertSame([], $this->app->make(ReleaseValidatorReader::class)->problems());

        $folder = storage_path('framework/testing/release-check-'.uniqid());
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);

        $files->put("{$folder}/broken.json", '{"version": 2,}');

        $this->beforeApplicationDestroyed(static fn (): bool => $files->deleteDirectory($folder));

        $this->app->instance(IntegrationRegistry::class, new IntegrationRegistry($this->app->make(IntegrationManifestReader::class), $folder));

        $problems = $this->app->make(ReleaseValidatorReader::class)->problems();

        $this->assertCount(1, $problems);
        $this->assertStringContainsString('broken.json', $problems[0]);
    }
}
