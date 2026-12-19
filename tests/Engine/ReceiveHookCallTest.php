<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[CommandTest(ReceiveHookCallCommand::class)]
final class ReceiveHookCallTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_hook_call_gets_the_states_response_and_is_recorded_on_its_run(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $run = $this->dispatch(new CreateDriverRunCommand($agent->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf('a-token'), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $call = HookCall::ofHookType(HookType::SessionStarted);

        $response = $this->dispatch(new ReceiveHookCallCommand($run->id, $call));

        $this->assertInstanceOf(HookResponse::class, $response);

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'driver_run_id' => $run->id,
            'event' => HookType::SessionStarted->value,
        ]);
    }
}
