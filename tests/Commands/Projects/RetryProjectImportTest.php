<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Contracts\CommandBus;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\ImportProject\ImportProjectCommand;
use App\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use App\Projects\Contracts\HostAddresses;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Only the owner's failed import is tried again, under a new attempt (story 'Retry network failure').
 */
#[TestsCommand(RetryProjectImportCommand::class)]
final class RetryProjectImportTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(HostAddresses::class, new class implements HostAddresses
        {
            public function of(string $hostName): array
            {
                return match ($hostName) {
                    'github.com' => ['140.82.121.3'],
                    'intranet.example' => ['10.0.0.8'],
                    'localhost' => ['127.0.0.1'],
                    'ipv6-local.example' => ['fe80::1'],
                    default => [],
                };
            }
        });
        $this->journal->owner()->enrollContainedHost('Box', [base_path()]);
    }

    public function test_only_the_owners_failed_import_is_tried_again(): void
    {
        $id = $this->import('key-1', 'https://github.com/acme/shop.git');
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $this->retry($id));

        ProjectImport::query()->findOrFail($id)->recordFailure('network unreachable');
        $this->retry($id);

        $this->assertSame(2, ProjectImport::query()->findOrFail($id)->attempt);
        $other = ProjectImport::create(
            ActorReference::forUser('01JOTHEROWNER0000000000001'),
            'key-2',
            'https://github.com/acme/shop.git',
            ProjectImport::query()->findOrFail($id)->host_id,
        );
        $other->recordFailure('network unreachable');
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $this->retry($other->id));
    }

    private function import(string $key, string $address): string
    {
        return $this->app->make(CommandBus::class)->run(new ImportProjectCommand($key, $address));
    }

    private function retry(string $id): void
    {
        $this->app->make(CommandBus::class)->run(new RetryProjectImportCommand($id));
    }
}
