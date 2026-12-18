<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\ForEachNode;

#[Tests(ScriptRunner::class)]
final class ScriptRunnerTest extends EngineTestCase
{
    /**
     * The source.
     */
    private const string SOURCE = <<<'SCRIPT'
        ON Journal.Agents.Hooks.PromptSubmitted AS hook
          IF hook.prompt IS "review"
            SEND "Read the diff."
          ELSE
            SEND "Say what you will do."
          END
        END
        ON Journal.Agents.Hooks.StopRequested AS hook
          REQUIRE hook.closingWords IS "done"
          DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: "01ARZ3NDEKTSV4RRFFQ69G5FAV", body: hook.closingWords)
        END
        SCRIPT;

    public function test_if_and_else_yield_the_line_of_the_branch_taken(): void
    {
        $review = $this->runScript(HookType::PromptSubmitted, ['prompt' => 'review']);
        $different = $this->runScript(HookType::PromptSubmitted, ['prompt' => 'hello']);

        $this->assertEquals([new ContextLine('Read the diff.')], $review);
        $this->assertEquals([new ContextLine('Say what you will do.')], $different);
    }

    public function test_a_requirement_that_fails_ends_the_handler_quietly(): void
    {
        $this->assertSame([], $this->runScript(HookType::StopRequested, ['closingWords' => 'later']));
    }

    public function test_dispatch_builds_the_command_from_its_named_values(): void
    {
        $yields = $this->runScript(HookType::StopRequested, ['closingWords' => 'done']);

        $this->assertInstanceOf(CreateMessageCommand::class, $yields[0]);
        $this->assertSame('done', $yields[0]->data->body);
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
            $script = ScriptParser::parse(
                "ON Journal.Agents.Hooks.StopRequested AS hook\n  IF {$condition}\n    SEND \"yes\"\n  END\nEND",
            );

            $yields = [
                ...new ScriptRunner()->run(
                    self::blocksOf($script, HookType::StopRequested),
                    $script->names,
                    [
                        'hook' => $hook,
                    ],
                    ScriptDelivery::inReply(),
                    [],
                ),
            ];

            $this->assertSame($expected, $yields !== [], $condition);
        }
    }

    public function test_an_agent_is_refused_a_forced_push(): void
    {
        $source = "ON Journal.Agents.Hooks.ToolRequested AS hook\n  REQUIRE hook.command IS NOT EMPTY\n  IF hook.command CONTAINS \"push --force\"\n    DENY \"Never push by force. Pull first, then push.\"\n  END\nEND";
        $script = ScriptParser::parse($source);
        $handlers = self::blocksOf($script, HookType::ToolRequested);

        $forced = [
            ...new ScriptRunner()->run(
                $handlers,
                $script->names,
                [
                    'hook' => [
                        'command' => 'git push --force',
                    ],
                ],
                ScriptDelivery::inReply(),
                [],
            ),
        ];

        $plain = [
            ...new ScriptRunner()->run(
                $handlers,
                $script->names,
                [
                    'hook' => [
                        'command' => 'git push',
                    ],
                ],
                ScriptDelivery::inReply(),
                [],
            ),
        ];

        $this->assertSame([], ScriptValidator::problemsOf($script));
        $this->assertEquals([StateResponse::deny('Never push by force. Pull first, then push.')], $forced);
        $this->assertSame([], $plain);
    }

    public function test_an_agent_must_say_what_it_did(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE NOT hook.isAfterRefusedStop\n  IF hook.closingWords IS EMPTY\n    DENY \"Say in one sentence what you did.\"\n  END\nEND";
        $script = ScriptParser::parse($source);
        $handlers = self::blocksOf($script, HookType::StopRequested);

        $silent = [
            ...new ScriptRunner()->run($handlers, $script->names, ['hook' => [
                'closingWords' => '',
                'isAfterRefusedStop' => false,
            ]], ScriptDelivery::inReply(), []),
        ];

        $again = [
            ...new ScriptRunner()->run($handlers, $script->names, ['hook' => [
                'closingWords' => '',
                'isAfterRefusedStop' => true,
            ]], ScriptDelivery::inReply(), []),
        ];

        $this->assertSame([], ScriptValidator::problemsOf($script));
        $this->assertInstanceOf(StateResponse::class, $silent[0]);
        $this->assertSame([], $again);
    }

    public function test_an_agent_starts_with_the_handover(): void
    {
        $script = ScriptParser::parse("ON Journal.Agents.Hooks.SessionStarted AS hook\n  SEND \"Read the handover before you start.\"\nEND");

        $yields = [
            ...new ScriptRunner()->run(
                self::blocksOf($script, HookType::SessionStarted),
                $script->names,
                [
                    'hook' => [],
                ],
                ScriptDelivery::inReply(),
                [],
            ),
        ];

        $this->assertEquals([new ContextLine('Read the handover before you start.')], $yields);
    }

    public function test_a_loop_runs_once_for_each_item_with_a_var_in_each_round(): void
    {
        $source = "ON Journal.Agents.Hooks.ToolRequested AS hook\n  FOR EACH file IN hook.files\n    VAR shown = file\n    SEND \"Changed {shown}\"\n  END\nEND";

        $this->assertEquals([
            new ContextLine('Changed a.php'),
            new ContextLine('Changed b.php'),
        ], $this->runWith($source, [
            'a.php',
            'b.php',
        ]));
    }

    public function test_a_loop_stops_after_a_hundred_rounds(): void
    {
        $source = "ON Journal.Agents.Hooks.ToolRequested AS hook\n  FOR EACH file IN hook.files\n    SEND file\n  END\nEND";
        $files = array_map(strval(...), range(1, ForEachNode::ROUND_LIMIT + 50));

        $this->assertCount(ForEachNode::ROUND_LIMIT, $this->runWith($source, $files));
    }

    public function test_a_loop_inside_a_loop_keeps_each_name(): void
    {
        $source = "ON Journal.Agents.Hooks.ToolRequested AS hook\n  FOR EACH first IN hook.files\n    FOR EACH second IN hook.files\n      SEND \"{first}{second}\"\n    END\n  END\nEND";
        $texts = array_column($this->runWith($source, ['a', 'b']), 'text');

        $this->assertSame(['aa', 'ab', 'ba', 'bb'], $texts);
    }

    public function test_a_text_puts_in_the_value_of_each_name(): void
    {
        $script = ScriptParser::parse("ON Journal.Agents.Hooks.ToolRequested AS hook\n  SEND \"You ran {hook.command} with {hook.tool}.\"\nEND");

        $yields = [
            ...new ScriptRunner()->run(self::blocksOf($script, HookType::ToolRequested), $script->names, ['hook' => [
                'command' => 'ls',
                'tool' => 'Bash',
            ]], ScriptDelivery::inReply(), []),
        ];

        $this->assertEquals([new ContextLine('You ran ls with Bash.')], $yields);
    }

    public function test_stop_ends_the_turn(): void
    {
        $script = ScriptParser::parse("ON Journal.Agents.Hooks.ToolRequested AS hook\n  STOP\nEND");

        $yields = [
            ...new ScriptRunner()->run(
                self::blocksOf($script, HookType::ToolRequested),
                $script->names,
                [
                    'hook' => [],
                ],
                ScriptDelivery::inReply(),
                [],
            ),
        ];

        $this->assertSame(HookDecision::Stop, $yields[0]->decision);
    }

    /**
     * @param  HookType  $hookType
     * @param  array<string, mixed>  $hook
     * @return list<mixed>
     */
    private function runScript(HookType $hookType, array $hook): array
    {
        $script = ScriptParser::parse(self::SOURCE);

        $yields = new ScriptRunner()->run(
            self::blocksOf($script, $hookType),
            $script->names,
            [
                'hook' => $hook,
            ],
            ScriptDelivery::inReply(),
            [],
        );

        return [
            ...$yields,
        ];
    }

    /**
     * The blocks of the parsed script that run for the type of hook.
     *
     * @param  ParsedScript  $script
     * @param  HookType  $hookType
     * @return list<BlockNode>
     */
    private static function blocksOf(ParsedScript $script, HookType $hookType): array
    {
        $trigger = 'Journal.Agents.Hooks.'.$hookType->name;

        return array_values(
            array_filter($script->blocks(), static fn (BlockNode $block): bool => $block->trigger === $trigger),
        );
    }

    /**
     * What the script gives for a tool call whose hook holds the list of files.
     *
     * @param  string  $source
     * @param  list<string>  $files
     * @return list<mixed>
     */
    private function runWith(string $source, array $files): array
    {
        $script = ScriptParser::parse($source);
        $blocks = self::blocksOf($script, HookType::ToolRequested);

        $objects = [
            'hook' => [
                'files' => $files,
            ],
        ];

        return [
            ...new ScriptRunner()->run($blocks, $script->names, $objects, ScriptDelivery::inReply(), []),
        ];
    }
}
