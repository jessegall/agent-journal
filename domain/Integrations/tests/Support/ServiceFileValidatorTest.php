<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\ReleaseValidatorReader;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Support\ServiceFileValidator;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceFileValidator::class)]
final class ServiceFileValidatorTest extends EngineTestCase
{
    public function test_the_shipped_service_file_passes_and_a_broken_one_is_a_fault_of_the_release(): void
    {
        $this->assertSame([], $this->app->make(ReleaseValidatorReader::class)->problems());

        $file = storage_path('framework/testing/release-check-'.uniqid().'.json');
        $files = new Filesystem();

        $files->ensureDirectoryExists(dirname($file));
        $files->put($file, '{"version": 2}');

        $this->beforeApplicationDestroyed(static fn (): bool => $files->delete($file));

        $this->app->instance(IntegrationRegistry::class, new IntegrationRegistry($files, $file));

        $problems = $this->app->make(ReleaseValidatorReader::class)->problems();

        $this->assertCount(1, $problems);
    }
}
