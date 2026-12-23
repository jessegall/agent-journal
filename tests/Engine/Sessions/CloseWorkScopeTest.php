<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Events\WorkScopeClosed;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\WorkScope;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CloseWorkScopeCommand::class)]
final class CloseWorkScopeTest extends EngineTestCase
{
    public function test_a_period_of_work_closes_once(): void
    {
        $token = DriverRun::hashOf('token');
        $open = new CreateDriverRunCommand($this->actor()->actorId(), 'chat', $token, StreamJsonDriver::class);
        $scopeId = DriverRun::query()->findOrFail($this->dispatch($open)->id)->work_scope_id->get();

        $this->recordEvents();

        $this->dispatch(new CloseWorkScopeCommand($scopeId));
        $this->dispatch(new CloseWorkScopeCommand($scopeId));

        $this->assertTrue(WorkScope::query()->findOrFail($scopeId)->closed_at->isDefined());
        $this->assertRaisedTimes(WorkScopeClosed::class, 1);
    }
}
