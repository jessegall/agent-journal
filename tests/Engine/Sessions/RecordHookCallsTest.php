<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordHookCallsCommand::class)]
final class RecordHookCallsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_calls_are_recorded_in_their_order_and_each_of_them_once(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $created = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );
        $observed = [self::editOf(HookType::ToolRequested), self::editOf(HookType::ToolFinished)];
        $command = new RecordHookCallsCommand($created->id, $observed);

        $this->assertSame(2, $this->dispatch($command));
        $this->assertSame(2, $this->dispatch($command));

        $events = DriverRun::query()->findOrFail($created->id)->allHookCalls()->sortBy('number')
            ->map(static fn (DriverRunHookCall $call): string => $call->event);

        $this->assertSame(
            [HookType::ToolRequested->value, HookType::ToolFinished->value],
            $events->values()->all(),
        );
    }

    /**
     * An edit that was let through, at the step.
     */
    private static function editOf(HookType $step): ObservedHookCall
    {
        $call = new HookCall($step->value, [], ToolType::Write, toolName: new Some('Edit'));

        return new ObservedHookCall($call->withHookId((string) Str::ulid()), HookResponse::neutral());
    }
}
