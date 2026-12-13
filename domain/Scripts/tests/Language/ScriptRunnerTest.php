<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;

#[Tests(ScriptRunner::class)]
final class ScriptRunnerTest extends EngineTestCase
{
    private const string SAMPLE_REQUIRED_HOOK_STOP = 'Required: hook.closingWords == "done"';

    private const string SOURCE = <<<'SCRIPT'
        ON Journal.Agents.Hooks.PromptSubmitted
          IF hook.prompt == "review"
            YIELD "Read the diff."
          ELSE
            YIELD "Say what you will do."
          END
        END
        ON Journal.Agents.Hooks.StopRequested
          REQUIRE hook.closingWords == "done"
          DISPATCH Domain.Tasks.Commands.CreateTask.CreateTaskCommand(title: hook.closingWords, brief: "From a script.")
        END
        SCRIPT;

    public function test_if_and_else_yield_the_line_of_the_branch_taken(): void
    {
        $review = $this->runScript(HookType::PromptSubmitted, ['prompt' => 'review']);
        $different = $this->runScript(HookType::PromptSubmitted, ['prompt' => 'hello']);

        $this->assertEquals([new ContextLine('Read the diff.')], $review);
        $this->assertEquals([new ContextLine('Say what you will do.')], $different);
    }

    public function test_a_requirement_that_fails_denies_with_what_was_required(): void
    {
        $yields = $this->runScript(HookType::StopRequested, ['closingWords' => 'later']);

        $this->assertInstanceOf(StateResponse::class, $yields[0]);
        $this->assertSame(HookDecision::Deny, $yields[0]->decision);
        $this->assertSame(self::SAMPLE_REQUIRED_HOOK_STOP, $yields[0]->reason->get());
    }

    public function test_dispatch_builds_the_command_from_its_named_values(): void
    {
        $yields = $this->runScript(HookType::StopRequested, ['closingWords' => 'done']);

        $this->assertInstanceOf(CreateTaskCommand::class, $yields[0]);
        $this->assertSame('done', $yields[0]->data->title);
    }

    /**
     * @param  array<string, mixed>  $hook
     * @return list<mixed>
     */
    private function runScript(HookType $hookType, array $hook): array
    {
        $script = ScriptParser::parse(self::SOURCE);
        $yields = new ScriptRunner()->run($script->handlersOf($hookType), ['hook' => $hook]);

        return [
            ...$yields,
        ];
    }
}
