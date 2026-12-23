<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

    public function test_a_call_sent_again_gets_its_first_answer_and_a_failed_one_leaves_nothing(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );
        $call = HookCall::ofHookType(HookType::PromptSubmitted);
        $receive = static fn (string $key): ReceiveHookCallCommand => new ReceiveHookCallCommand(
            $run->id,
            $call,
            new Some(HookRequest::of($key, 'the prompt')),
        );

        try {
            $this->dispatch($receive(str_repeat('too long', 20)));
            $this->fail('A call whose answer cannot be kept went through.');
        } catch (QueryException) {
            $this->assertDatabaseCount('driver_run_hook_calls', 0);
        }

        $first = $this->dispatch($receive('call-1'));
        $again = $this->dispatch($receive('call-1'));

        $this->assertFalse($first->isRepeated);
        $this->assertTrue($again->isRepeated);
        $this->assertSame($first->decision, $again->decision);
        $this->assertTrue($again->context->isSameAs($first->context));
        $this->assertDatabaseCount('driver_run_hook_calls', 1);
    }

    public function test_an_answer_no_hook_asks_for_any_more_is_let_go_after_a_day(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );

        foreach (['yesterday', 'today'] as $key) {
            $call = HookCall::ofHookType(HookType::PromptSubmitted);

            $this->dispatch(new ReceiveHookCallCommand($run->id, $call, new Some(HookRequest::of($key, 'the prompt'))));

            $this->travel(13)->hours();
        }

        $this->app->make(HookReceiptLog::class)->deleteOld();

        $this->assertSame(['today'], DB::table('hook_receipts')->pluck('request_key')->all());
    }
}
