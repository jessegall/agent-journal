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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordHookCallsCommand::class)]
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

    public function test_a_long_batch_asks_as_much_of_the_calls_before_it_as_a_short_one(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $created = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );

        $short = $this->readsOfRecording($created->id, 1);
        $long = $this->readsOfRecording($created->id, 6);

        $this->assertSame($short, $long);

        $numbers = DriverRun::query()->findOrFail($created->id)->allHookCalls()->pluck('number')->sort()->values()->all();

        $this->assertSame(range(1, 7), $numbers);
    }

    /**
     * How often the calls of runs are read while so many of them are recorded together.
     */
    private function readsOfRecording(string $runId, int $count): int
    {
        $observed = array_map(static fn (): ObservedHookCall => self::editOf(HookType::ToolRequested), range(1, $count));

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->dispatch(new RecordHookCallsCommand($runId, $observed));

        $queries = array_column(DB::getQueryLog(), 'query');

        DB::disableQueryLog();

        return count(preg_grep('/^select .*"driver_run_hook_calls"/', $queries));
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
