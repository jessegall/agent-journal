<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Runs;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptTriggerRunner::class)]
final class ScriptTriggerRunnerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    /**
     * A script that waits for a stop only.
     */
    private const string STOP_SCRIPT = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON StopRequested AS hook\n  SEND \"Wait\"\nEND\n";

    /**
     * A script with two blocks for one hook, each of which counts on in the same store.
     */
    private const string COUNT_SCRIPT = <<<'SCRIPT'
        USE Journal.Agents.Hooks

        GLOBAL SCOPE Journal.Actors.Scope.Agent

        LOCAL STORE runs AS counted = 0

        ON StopRequested AS hook
          SET counted = counted + 1
          SEND "counted={counted}"
        END

        ON StopRequested AS hook
          SET counted = counted + 1
          SEND "counted={counted}"
        END
        SCRIPT;

    public function test_a_hook_no_script_waits_for_reads_nothing_from_the_database(): void
    {
        $this->actor();

        $agentId = $this->agentActor()->actorId();

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Wait', source: self::STOP_SCRIPT)),
        );

        $scripts = $this->domain(ScriptTriggerRunner::class);

        // The first question loads the saved scripts, once for the process.
        $this->assertTrue($scripts->isWaitedFor(HookType::StopRequested));

        DB::enableQueryLog();

        $given = $this->givenAt($scripts, $agentId, HookType::ToolRequested);

        $this->assertSame([], DB::getQueryLog());
        $this->assertSame([], $given);
        $this->assertCount(1, $this->givenAt($scripts, $agentId, HookType::StopRequested));
    }

    public function test_matching_blocks_read_a_shared_store_once_and_keep_the_last_value(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Count', source: self::COUNT_SCRIPT)),
        );

        $scripts = $this->domain(ScriptTriggerRunner::class);

        $given = [];
        $storeReads = $this->queriesOn(
            'script_store_values',
            function () use ($scripts, $agent, &$given): void {
                $given = $this->givenAt($scripts, $agent->actorId(), HookType::StopRequested);
            },
        );

        $lines = array_filter($given, static fn (mixed $effect): bool => $effect instanceof ContextLine);

        $this->assertSame(['counted=1', 'counted=2'], array_column($lines, 'text'));
        $this->assertCount(1, $storeReads);

        $batch = $given[array_key_last($given)];
        $this->assertInstanceOf(AtomicCommandBatch::class, $batch);

        foreach ($batch->steps as $command) {
            $this->dispatch($command);
        }

        $this->assertDatabaseHas('script_store_values', [
            'name' => 'runs',
            'value' => '{"value":2}',
        ]);
    }

    /**
     * What the scripts give at the hook moment of the actor.
     *
     * @param  ScriptTriggerRunner  $scripts
     * @param  string  $actorId
     * @param  HookType  $hookType
     * @return list<mixed>
     */
    private function givenAt(ScriptTriggerRunner $scripts, string $actorId, HookType $hookType): array
    {
        $call = new HookCall(
            $hookType->value,
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $given = $scripts->evaluate($actorId, $hookType, $call, ScriptDeliveryData::inReply());

        return iterator_to_array($given, false);
    }
}
