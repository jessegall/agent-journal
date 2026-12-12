<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;

#[Tests(ScriptRunner::class)]
final class ScriptRunnerTest extends EngineTestCase
{
    private const string SAMPLE_REQUIRED_HOOK_STOP = 'Required: hook.stop.closingWords == "done"';

    private const string SOURCE = <<<'SCRIPT'
        ON PromptSubmitted
          IF hook.prompt.text == "review"
            YIELD "Read the diff."
          ELSE
            YIELD "Say what you will do."
          END
        END
        ON STOP
          REQUIRE hook.stop.closingWords == "done"
          DISPATCH Domain.Tasks.Commands.CreateTask.CreateTaskCommand(title: hook.stop.closingWords, brief: "From a script.")
        END
        SCRIPT;

    public function test_if_and_else_yield_the_line_of_the_branch_taken(): void
    {
        $review = $this->runScript('PromptSubmitted', ['prompt' => ['text' => 'review']]);
        $different = $this->runScript('PromptSubmitted', ['prompt' => ['text' => 'hello']]);

        $this->assertEquals([new ContextLine('Read the diff.')], $review);
        $this->assertEquals([new ContextLine('Say what you will do.')], $different);
    }

    public function test_a_requirement_that_fails_denies_with_what_was_required(): void
    {
        $yields = $this->runScript('StopRequested', ['stop' => ['closingWords' => 'later']]);

        $this->assertInstanceOf(StateResponse::class, $yields[0]);
        $this->assertSame(HookDecision::Deny, $yields[0]->decision);
        $this->assertSame(self::SAMPLE_REQUIRED_HOOK_STOP, $yields[0]->reason->get());
    }

    public function test_dispatch_builds_the_command_as_the_agent(): void
    {
        $yields = $this->runScript('StopRequested', ['stop' => ['closingWords' => 'done']]);

        $this->assertInstanceOf(CreateTaskCommand::class, $yields[0]);
        $this->assertSame('agent-id', $yields[0]->authenticatedActorId);
    }

    /**
     * @param  array<string, mixed>  $hook
     * @return list<mixed>
     */
    private function runScript(string $trigger, array $hook): array
    {
        $script = ScriptParser::parse(self::SOURCE);
        $yields = new ScriptRunner()->run($script, $trigger, ['hook' => $hook], 'agent-id');

        return [
            ...$yields,
        ];
    }
}
