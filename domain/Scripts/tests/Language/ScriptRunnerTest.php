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
use Domain\Scripts\Language\ScriptValidator;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;

#[Tests(ScriptRunner::class)]
final class ScriptRunnerTest extends EngineTestCase
{
    private const string SAMPLE_REQUIRED_HOOK_STOP = 'Required: hook.closingWords IS "done"';

    private const string SOURCE = <<<'SCRIPT'
        ON Journal.Agents.Hooks.PromptSubmitted
          IF hook.prompt IS "review"
            YIELD "Read the diff."
          ELSE
            YIELD "Say what you will do."
          END
        END
        ON Journal.Agents.Hooks.StopRequested
          REQUIRE hook.closingWords IS "done"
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

    public function test_every_comparison_holds_as_it_says(): void
    {
        $cases = [
            [
                'hook.closingWords IS "done"',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.closingWords IS NOT "done"',
                [
                    'closingWords' => 'done',
                ],
                false,
            ],
            [
                'hook.closingWords IS ONE OF ("open", "done")',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.closingWords IS EMPTY',
                [
                    'closingWords' => '',
                ],
                true,
            ],
            [
                'hook.closingWords IS EMPTY',
                [
                    'closingWords' => '0',
                ],
                false,
            ],
            [
                'hook.closingWords IS NOT EMPTY',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.closingWords CONTAINS "on"',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.closingWords STARTS WITH "do"',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.closingWords ENDS WITH "ne"',
                [
                    'closingWords' => 'done',
                ],
                true,
            ],
            [
                'hook.count > 2',
                [
                    'count' => 3,
                ],
                true,
            ],
            [
                'hook.count >= 3',
                [
                    'count' => 3,
                ],
                true,
            ],
            [
                'hook.count < 3',
                [
                    'count' => 3,
                ],
                false,
            ],
            [
                'hook.count <= 3',
                [
                    'count' => 3,
                ],
                true,
            ],
            [
                'hook.isAfterRefusedStop',
                [
                    'isAfterRefusedStop' => true,
                ],
                true,
            ],
        ];

        foreach ($cases as [$condition, $hook, $expected]) {
            $script = ScriptParser::parse("ON Journal.Agents.Hooks.StopRequested\n  IF {$condition}\n    YIELD \"yes\"\n  END\nEND");

            $yields = [
                ...new ScriptRunner()->run($script->handlersOf(HookType::StopRequested), ['hook' => $hook]),
            ];

            $this->assertSame($expected, $yields !== [], $condition);
        }
    }

    public function test_an_agent_is_refused_a_forced_push(): void
    {
        $source = "ON Journal.Agents.Hooks.ToolRequested\n  REQUIRE hook.command IS NOT EMPTY\n  REQUIRE NOT hook.command CONTAINS \"push --force\"\nEND";
        $script = ScriptParser::parse($source);
        $handlers = $script->handlersOf(HookType::ToolRequested);

        $forced = [
            ...new ScriptRunner()->run($handlers, ['hook' => ['command' => 'git push --force']]),
        ];

        $plain = [
            ...new ScriptRunner()->run($handlers, ['hook' => ['command' => 'git push']]),
        ];

        $this->assertSame([], ScriptValidator::problemsOf($script));
        $this->assertInstanceOf(StateResponse::class, $forced[0]);
        $this->assertSame([], $plain);
    }

    public function test_an_agent_must_say_what_it_did(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested\n  REQUIRE hook.isAfterRefusedStop OR hook.closingWords IS NOT EMPTY\nEND";
        $script = ScriptParser::parse($source);
        $handlers = $script->handlersOf(HookType::StopRequested);

        $silent = [
            ...new ScriptRunner()->run($handlers, ['hook' => ['closingWords' => '', 'isAfterRefusedStop' => false]]),
        ];

        $again = [
            ...new ScriptRunner()->run($handlers, ['hook' => ['closingWords' => '', 'isAfterRefusedStop' => true]]),
        ];

        $this->assertSame([], ScriptValidator::problemsOf($script));
        $this->assertInstanceOf(StateResponse::class, $silent[0]);
        $this->assertSame([], $again);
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
