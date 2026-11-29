<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Contracts\CommandBus;
use App\Models\Hosts\HostInstruction;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\ImportProject\ImportProjectCommand;
use App\Projects\Commands\StartProjectClone\StartProjectCloneCommand;
use App\Projects\Contracts\HostAddresses;
use App\Projects\Enums\ProjectImportStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The clone of an import's current attempt is placed on its host once per delivery, and an attempt that is no longer
 * current places nothing.
 */
#[TestsCommand(StartProjectCloneCommand::class)]
final class StartProjectCloneTest extends TestCase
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

    public function test_each_delivery_of_the_current_attempt_places_one_clone_and_an_old_attempt_none(): void
    {
        $id = $this->app->make(CommandBus::class)->run(new ImportProjectCommand('key-1', 'https://github.com/acme/shop.git'));
        $placed = HostInstruction::query()->count();

        $this->journal->asSystem(new StartProjectCloneCommand($id, 1, 1));
        $this->journal->asSystem(new StartProjectCloneCommand($id, 1, 1));
        $this->journal->asSystem(new StartProjectCloneCommand($id, 2, 1));

        $this->assertSame(
            [1, ProjectImportStatus::Cloning],
            [HostInstruction::query()->count() - $placed, ProjectImport::query()->findOrFail($id)->status],
        );
    }
}
