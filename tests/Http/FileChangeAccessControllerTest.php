<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\FileChangeAccessController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FileChangeAccessController::class)]
final class FileChangeAccessControllerTest extends EngineTestCase
{
    public function test_only_the_key_of_a_run_is_let_in(): void
    {
        $tokenHash = DriverRun::hashOf('run-key');

        $this->dispatch(
            new CreateDriverRunCommand($this->actor()->actorId(), 'chat', $tokenHash, StreamJsonDriver::class),
        );

        $this->withToken('run-key')->get('/file-changes')->assertNoContent();
        $this->withToken('other-key')->get('/file-changes')->assertUnauthorized();
        $this->withoutToken()->get('/file-changes')->assertUnauthorized();
    }
}
