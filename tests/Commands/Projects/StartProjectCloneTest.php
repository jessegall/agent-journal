<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Contracts\CommandBus;
use App\Hosts\HostInstructionPlacement;
use App\Hosts\Protocol\HostRefusal;
use App\Models\Hosts\HostInstruction;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\ImportProject\ImportProjectCommand;
use App\Projects\Commands\StartProjectClone\StartProjectCloneCommand;
use App\Projects\Contracts\HostAddresses;
use App\Projects\Enums\ProjectCloneResult;
use App\Projects\Enums\ProjectImportStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The clone of an import's current attempt is placed on its host once per delivery, lives as long as its run may take,
 * and an attempt that is no longer current places nothing; a clone the host refuses fails the import, to be tried again.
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

    public function test_the_clone_lives_past_the_usual_time_by_its_run_s_deadline(): void
    {
        $id = $this->app->make(CommandBus::class)->run(new ImportProjectCommand('key-1', 'https://github.com/acme/shop.git'));

        $this->journal->asSystem(new StartProjectCloneCommand($id, 1, 1));

        $clone = $this->journal->hostInstructionsOn('Box')[0];
        $this->assertGreaterThan(
            HostInstructionPlacement::INSTRUCTION_SECONDS,
            (int) $clone->created_at?->diffInSeconds($clone->expires_at),
        );
    }

    public function test_a_clone_the_host_refused_fails_the_import_to_be_tried_again(): void
    {
        $id = $this->app->make(CommandBus::class)->run(new ImportProjectCommand('key-1', 'https://github.com/acme/shop.git'));
        $this->journal->asSystem(new StartProjectCloneCommand($id, 1, 1));

        $this->journal->hostInstruction($this->journal->hostInstructionsOn('Box')[0], fn (TestHostInstruction $clone) => $clone
            ->refuse(HostRefusal::NotAdmitted));

        $import = ProjectImport::query()->findOrFail($id);
        $this->journal->assertResult(
            [ProjectImportStatus::Failed, ProjectCloneResult::Network->failureText()],
            [$import->status, $import->failure],
        );
    }
}
