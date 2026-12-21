<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\FileChangesController;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FileChangesController::class)]
final class FileChangesControllerTest extends EngineTestCase
{
    private const string TOKEN = 'scan-token';

    public function test_a_scan_report_is_recorded_under_the_run_its_token_names(): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), 'chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, workingFolder: None::create()));

        $report = [
            'folder' => '/projects/scratch',
            'changes' => [
                [
                    'path' => 'notes.md',
                    'type' => 'update',
                    'added' => 1,
                    'removed' => 1,
                    'entries' => [
                        [
                            'type' => 'del',
                            'text' => 'old',
                        ],
                        [
                            'type' => 'add',
                            'text' => 'new',
                        ],
                        [
                            'type' => 'context',
                            'text' => '',
                        ],
                    ],
                ],
            ],
        ];

        $this->withToken(self::TOKEN)->postJson('/file-changes', $report)->assertNoContent();

        $this->assertDatabaseHas('driver_run_file_changes', [
            'driver_run_id' => $run->id,
            'path' => 'notes.md',
            'removed' => 1,
        ]);
    }

    public function test_a_report_without_a_valid_token_is_refused(): void
    {
        $this->withToken('nobody')->postJson('/file-changes', ['changes' => []])->assertUnauthorized();

        $this->assertDatabaseCount('driver_run_file_changes', 0);
    }
}
