<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Runs;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptTriggerRunner::class)]
final class ScriptTriggerRunnerTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * A script that waits for a stop only.
     */
    private const string STOP_SCRIPT = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON StopRequested AS hook\n  SEND \"Wait\"\nEND\n";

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
