<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\States\Enums\HookType;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Comparisons\InequalityComparison;
use Domain\Scripts\Enums\ScriptType;
use Domain\Scripts\Language\Grammar\Nodes\AndNode;
use Domain\Scripts\Language\Grammar\Nodes\ComparisonNode;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\ListNode;
use Domain\Scripts\Language\Grammar\Nodes\NotNode;
use Domain\Scripts\Language\Grammar\Nodes\OrNode;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Nodes\DispatchNode;
use Domain\Scripts\Nodes\IfNode;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Domain\Scripts\Tests\Fixtures\StartsWithout;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ScriptParser::class)]
final class ScriptParserTest extends EngineTestCase
{
    public function test_every_script_of_the_example_library_reads_as_before(): void
    {
        $library = (string) file_get_contents(base_path('domain/Scripts/resources/examples/examples.json'));
        $examples = json_decode($library, true, flags: JSON_THROW_ON_ERROR);

        foreach ($examples as $example) {
            $script = ScriptParser::parse($example['source']);

            $this->assertNotSame([], $script->handlers, $example['id']);
        }

        $this->assertCount(104, $examples);
    }

    public function test_a_handler_reads_its_trigger_and_nested_statements(): void
    {
        $source = <<<'SCRIPT'
            # A comment.
            USE Journal.Inboxes.Events
            ON MessageCreated AS event
              IF event.inboxId IS "handover" AND NOT (event.number IS 1 OR event.number IS 2)
                DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: "Seen, thanks.")
              ELSE
                SEND "Nothing to do."
              END
            END
            SCRIPT;

        $handler = ScriptParser::parse($source)->handlers[0];
        $branch = $handler->statements[0];

        $this->assertSame('MessageCreated', $handler->triggerName);
        $this->assertSame('Journal.Inboxes.Events.MessageCreated', $handler->trigger->get()->name());
        $this->assertSame('event', $handler->valuesName);
        $this->assertInstanceOf(IfNode::class, $branch);
        $this->assertInstanceOf(DispatchNode::class, $branch->children[0]);
        $this->assertSame(['inboxId', 'body'], array_column($branch->children[0]->arguments, 'name'));
        $this->assertCount(1, $branch->otherwise);
    }

    public function test_and_binds_before_or_and_not_before_both(): void
    {
        $condition = $this->conditionOf('NOT a IS 1 AND b OR c IS NOT "x"');

        $this->assertInstanceOf(OrNode::class, $condition);
        $this->assertInstanceOf(AndNode::class, $condition->conditions[0]);
        $this->assertInstanceOf(NotNode::class, $condition->conditions[0]->conditions[0]);
        $this->assertInstanceOf(ComparisonNode::class, $condition->conditions[1]);
        $this->assertSame(
            Condition::of(InequalityComparison::class)->phrase,
            $condition->conditions[1]->comparisonWords,
        );
    }

    public function test_an_operand_is_a_field_or_the_value_it_writes(): void
    {
        $this->assertSame('a"b', $this->conditionOf('"a\"b"')->value);
        $this->assertSame(-1.5, $this->conditionOf('-1.5')->value);
        $this->assertTrue($this->conditionOf('true')->value);
        $this->assertInstanceOf(ListNode::class, $this->conditionOf('a IS ONE OF ("open", "started")')->right);
        $this->assertSame(['hook', 'prompt'], $this->conditionOf('hook.prompt')->path);
    }

    public function test_the_values_of_a_command_stand_on_several_lines(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  DISPATCH Some.Command(\n    title: \"One, two\",\n    count: 2,\n  )\nEND";
        $handler = ScriptParser::parse($source)->handlers[0];
        $dispatch = $handler->statements[0];

        $this->assertInstanceOf(DispatchNode::class, $dispatch);
        $this->assertSame(['title', 'count'], array_column($dispatch->arguments, 'name'));
        $this->assertSame(4, $dispatch->arguments[1]->position->line);
        $this->assertSame(6, $handler->endLine);
    }

    public function test_a_var_is_known_in_its_block_and_unknown_after_its_end(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH word IN (\"a\", \"b\")\n    VAR shown = word\n    SEND \"{shown}\"\n  END\n  SEND \"{shown}\"\nEND";

        $this->assertSame(6, $this->refusedLineOf($source));
    }

    public function test_a_loop_over_what_is_no_list_is_refused(): void
    {
        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH word IN \"a\"\n    SEND word\n  END\nEND"),
        );
    }

    public function test_set_takes_only_a_store_of_the_script_and_a_value_of_its_type(): void
    {
        $this->assertSame(
            4,
            $this->refusedLineOf("ACTOR STORE stops = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  SET stops = \"many\"\nEND"),
        );

        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  SET stops = 1\nEND"),
        );

        $this->assertSame(
            4,
            $this->refusedLineOf("LOCAL STORE label = \"a\"\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  SET label = label + 1\nEND"),
        );
    }

    public function test_clear_takes_only_a_store_the_script_declares_with_the_same_words(): void
    {
        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  CLEAR LOCAL STORE stops\nEND"),
        );

        $this->assertSame(
            4,
            $this->refusedLineOf("ACTOR STORE stops = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  CLEAR LOCAL STORE stops\nEND"),
        );
    }

    public function test_each_name_stands_for_one_value_in_a_script(): void
    {
        $handler = "\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND";

        $this->assertSame(3, $this->refusedLineOf("GLOBAL STORE reviews = 0\n\nLOCAL STORE reviews = 0".$handler));

        $actual = $this->refusedLineOf("LOCAL STORE reviews AS a = 0\n\nLOCAL STORE reviews AS b = 0".$handler);

        $this->assertSame(
            3,
            $actual,
        );

        $this->assertSame(
            4,
            $this->refusedLineOf("ACTOR STORE stops = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  VAR stops = 1\nEND"),
        );

        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH word IN (\"a\")\n    VAR word = 1\n  END\nEND"),
        );

        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  VAR count = 1\n  SET count = 2\nEND"),
        );
    }

    public function test_a_var_stands_in_two_blocks_side_by_side_and_as_names_a_second_store(): void
    {
        $source = "GLOBAL STORE reviews = 0\n\nLOCAL STORE reviews AS local_reviews = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  IF true\n    VAR total = 1\n  END\n  IF true\n    VAR total = 2\n  END\n  SET local_reviews = reviews + 1\nEND";

        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($source)));
    }

    public function test_the_validator_gives_every_problem_with_its_line(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  IF task.id\n  END\n  DISPATCH No.Command()\n  IF hook.nothing\n  END\nEND\n\nON No.Such.Trigger AS hook\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([2, 4, 5, 9], array_column($problems, 'scriptLine'));
    }

    public function test_a_trigger_is_found_by_its_short_name_once_a_use_names_its_group(): void
    {
        $short = ScriptParser::parse("USE Journal.Agents.Hooks\n\nON ToolRequested AS hook\n  IF hook.command\n  END\nEND");
        $full = ScriptParser::parse("ON Journal.Agents.Hooks.ToolRequested AS hook\nEND");

        $this->assertSame([], ScriptValidator::problemsOf($short));
        $this->assertSame([], ScriptValidator::problemsOf($full));
        $this->assertSame(
            HookType::ToolRequested,
            TriggeredBy::of($short->handlers[0]->trigger->get()->trigger)->source,
        );
    }

    public function test_a_short_name_without_its_use_says_which_use_to_add(): void
    {
        $problems = ScriptValidator::problemsOf(ScriptParser::parse("ON MessageCreated AS event\nEND"));

        $expected = __('scripts.language.script_name_resolver.problem_with.add_use', [
            'name' => 'MessageCreated',
            'group' => 'Journal.Inboxes.Events',
        ]);

        $this->assertSame([$expected], array_column($problems, 'reason'));
    }

    public function test_a_short_name_two_used_groups_share_is_written_out(): void
    {
        $source = "USE Journal.Inboxes.Events\nUSE Journal.EchoWords.Events\n\nON MessageCreated AS event\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));
        $expected = __('scripts.language.script_name_resolver.problem_with.two_groups', ['name' => 'MessageCreated']);

        $this->assertSame([$expected], array_column($problems, 'reason'));
    }

    public function test_a_word_of_a_comparison_without_the_words_it_needs_is_refused(): void
    {
        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE hook.closingWords ENDS \"x\"\nEND"),
        );

        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE EMPTY\nEND"),
        );

        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE hook.closingWords == \"x\"\nEND"),
        );
    }

    public function test_a_field_of_a_value_that_has_none_is_refused_at_its_line(): void
    {
        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  VAR words = hook.event\n  SEND hook.closingWords.first\nEND"),
        );

        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  VAR words = hook.event\n  SEND words.first\nEND"),
        );
    }

    public function test_the_item_of_a_list_value_has_the_type_of_its_items(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    REQUIRE file STARTS WITH \"src/\"\n  END\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([], $problems);

        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    REQUIRE file > 2\n  END\nEND"),
        );

        $this->assertSame(
            3,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    SEND file.name\n  END\nEND"),
        );
    }

    public function test_null_is_no_value_but_a_field_the_script_does_not_have(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE hook.closingWords IS null\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([2], array_column($problems, 'scriptLine'));
    }

    public function test_a_comparison_of_values_it_does_not_take_is_refused(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE hook.isAfterRefusedStop STARTS WITH \"x\"\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $expected = __('scripts.language.grammar.nodes.comparison.type', [
            'words' => 'STARTS WITH',
            'type' => ScriptType::YesNo->label(),
        ]);

        $this->assertSame([$expected], array_column($problems, 'reason'));
    }

    public function test_a_comparison_a_test_domain_adds_shares_its_first_word(): void
    {
        $condition = $this->conditionOf('hook.closingWords STARTS WITHOUT "no"');

        $this->assertInstanceOf(ComparisonNode::class, $condition);
        $this->assertSame(Condition::of(StartsWithout::class)->phrase, $condition->comparisonWords);
    }

    public function test_every_mistake_is_listed_with_its_line(): void
    {
        $source = "USE Journal.Agents.Hooks\nUSE Journal.Actors.Scope\n\nLOCAL SCOPE Agent\n\nON StopRequested AS hook\n  SEND unquoted\n  SEND \"Fine.\"\n  REQUIRE hook.closingWords ENDS \"x\"\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));
        $localScope = __('scripts.language.script_layout_validator.local_scope');

        $this->assertSame([4, 7, 9], array_column($problems, 'scriptLine'));
        $this->assertSame($localScope, $problems[0]->reason);
    }

    public function test_a_mistake_names_its_column_and_length(): void
    {
        $problems = ScriptValidator::problemsOf(
            ScriptParser::parse("ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"a\" \"b\"\nEND"),
        );

        $this->assertSame([2, 12, 3], [$problems[0]->scriptLine, $problems[0]->column, $problems[0]->length]);
    }

    public function test_blank_lines_say_what_belongs_together(): void
    {
        $cases = [
            "USE Journal.Agents.Hooks\n\nUSE Journal.Actors.Scope\n\nON StopRequested AS hook\nEND" => [3],
            "USE Journal.Agents.Hooks\nON StopRequested AS hook\nEND" => [2],
            "USE Journal.Agents.Hooks\n\nON StopRequested AS hook\nEND\nON PromptSubmitted AS hook\nEND" => [5],
            "USE Journal.Agents.Hooks\n\nON StopRequested AS hook\nEND\n\n\nON PromptSubmitted AS hook\nEND" => [7],
            "USE Journal.Agents.Hooks\n\nON StopRequested AS hook\nEND\n\nUSE Journal.Actors.Scope" => [6],
            "USE Journal.Agents.Hooks\n\nON StopRequested AS hook\nEND\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent" => [
                6,
            ],
            "USE Journal.Agents.Hooks\n\n# A note.\nON StopRequested AS hook\nEND\n\n# Another.\nON PromptSubmitted AS hook\nEND" => [],
        ];

        foreach ($cases as $source => $lines) {
            $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

            $this->assertSame($lines, array_column($problems, 'scriptLine'), $source);
        }
    }

    public function test_deny_and_stop_only_stand_in_a_hook_handler(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nON MessageCreated AS event\n  DENY \"No.\"\n  STOP\n  SEND \"Seen {event.body} and {event.nothing}.\"\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([4, 5, 6], array_column($problems, 'scriptLine'));
    }

    public function test_a_command_takes_one_value_without_a_name_or_its_named_values(): void
    {
        $cases = [
            '  DISPATCH Journal.Inboxes.Commands.ReadMessage event.messageId' => [],
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: "x")' => [],
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId)' => [4],
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.number, body: "x")' => [4],
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: "x", title: "y")' => [4],
            '  DISPATCH Journal.Tasks.Commands.CreateTask(title: "x")' => [4],
        ];

        foreach ($cases as $line => $lines) {
            $source = "USE Journal.Inboxes.Events\n\nON MessageCreated AS event\n{$line}\nEND";
            $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

            $this->assertSame($lines, array_column($problems, 'scriptLine'), $line);
        }
    }

    public function test_a_script_has_one_global_scope(): void
    {
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.StopRequested AS hook\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([3], array_column($problems, 'scriptLine'));
    }

    public function test_an_unknown_scope_is_refused_on_the_line_of_its_handler(): void
    {
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Nobody\n\nON Journal.Agents.Hooks.StopRequested AS hook\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $expected = __('scripts.language.script_name_resolver.problem_with.unknown_scope', [
            'name' => 'Journal.Actors.Scope.Nobody',
        ]);

        $this->assertSame([$expected], array_column($problems, 'reason'));
    }

    public function test_on_and_use_stand_only_at_the_top_of_a_script(): void
    {
        $this->assertSame(
            2,
            $this->refusedLineOf("ON Journal.Agents.Hooks.StopRequested AS hook\n  USE Journal.Agents.Hooks\nEND"),
        );
    }

    public function test_a_block_names_its_values_freely_with_as(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS myVarlol\n  IF myVarlol.body CONTAINS \"status\"\n    SEND \"Seen {myVarlol.number}\"\n  END\nEND\n";
        $script = ScriptParser::parse($source);

        $this->assertSame('myVarlol', $script->handlers[0]->valuesName);
        $this->assertSame([], ScriptValidator::problemsOf($script));
    }

    public function test_a_block_without_as_and_one_that_reads_another_name_are_refused(): void
    {
        $withoutAs = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated\n  SEND \"Seen\"\nEND\n";
        $secondName = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS message\n  SEND \"Seen {event.number}\"\nEND\n";

        $this->assertSame(5, $this->refusedLineOf($withoutAs));
        $this->assertSame(6, $this->refusedLineOf($secondName));
    }

    public function test_the_classic_mistakes_are_refused_with_their_line(): void
    {
        $mistakes = [
            1 => "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"No end.\"\n",
            2 => "\nON\nEND\n",
            3 => "\n\nELSE\n",
            4 => "\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  SEND unquoted\nEND\n",
            5 => "\n\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE hook.closingWords IS\nEND\n",
            6 => "ON Journal.Agents.Hooks.StopRequested AS hook\n  IF hook.isAfterRefusedStop\n IF hook.isAfterRefusedStop\n IF hook.isAfterRefusedStop\n IF hook.isAfterRefusedStop\n IF hook.isAfterRefusedStop\n END\n END\n END\n END\n END\nEND\n",
            7 => "ON Journal.Agents.Hooks.StopRequested AS hook\n\n\n\n\n\n  REQUIRE (a IS 1\nEND\n",
            8 => "ON Journal.Agents.Hooks.StopRequested AS hook\n\n\n\n\n\n\n  DISPATCH Some.Command(title)\nEND\n",
            9 => "ON Journal.Agents.Hooks.StopRequested AS hook\n\n\n\n\n\n\n\n  SEND \"Done.\" # note\nEND\n",
        ];

        $this->assertSame(array_keys($mistakes), array_values(array_map($this->refusedLineOf(...), $mistakes)));
    }

    /**
     * The line a script is refused at.
     */
    public function test_a_line_that_cannot_work_for_an_actor_of_the_block_is_refused(): void
    {
        $redirectForAgents = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REDIRECT Chat event.inboxId\nEND\n";
        $stopForUsers = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  STOP\nEND\n";
        $redirectForAny = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  REDIRECT Chat event.inboxId\nEND\n";

        $this->assertSame(7, $this->refusedLineOf($redirectForAgents));
        $this->assertSame(6, $this->refusedLineOf($stopForUsers));
        $this->assertSame(7, $this->refusedLineOf($redirectForAny));
    }

    public function test_an_if_on_the_actor_type_narrows_its_branch_and_its_else_to_the_rest(): void
    {
        $inIf = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\"\n    REDIRECT Chat event.inboxId\n  END\nEND\n";
        $inElse = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.Agent\" AND event.number IS 1\n    SEND \"First\"\n  ELSE\n    REDIRECT Chat event.inboxId\n  END\nEND\n";
        $throughOr = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\" OR event.number IS 1\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

        $plainElse = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.Agent\"\n    SEND \"First\"\n  ELSE\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($inIf)));
        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($plainElse)));
        $this->assertSame(10, $this->refusedLineOf($inElse));
        $this->assertSame(8, $this->refusedLineOf($throughOr));
    }

    public function test_a_block_before_a_command_changes_nothing(): void
    {
        $source = "USE Journal.Inboxes.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nLOCAL STORE tries = 0\n\nON CreateMessageRequested AS hook\n  SET tries = tries + 1\nEND\n";

        $this->assertSame(8, $this->refusedLineOf($source));
    }

    public function test_a_value_of_a_fixed_set_that_does_not_exist_is_refused(): void
    {
        $known = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Open\n    SEND \"Open\"\n  END\nEND\n";
        $unknown = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Done\n    SEND \"Done\"\n  END\nEND\n";

        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($known)));
        $this->assertSame(6, $this->refusedLineOf($unknown));
    }

    /**
     * @param  string  $source
     * @return int
     */
    private function refusedLineOf(string $source): int
    {
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        if ($problems === []) {
            $this->fail($source);
        }

        return $problems[0]->scriptLine;
    }

    /**
     * The condition a text writes after IF.
     */
    private function conditionOf(string $text): ConditionNode
    {
        $statement = ScriptParser::parse(
            "ON Journal.Agents.Hooks.StopRequested AS hook\n  IF {$text}\n  END\nEND",
        )->handlers[0]->statements[0];

        $this->assertInstanceOf(IfNode::class, $statement);

        return $statement->condition;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }
}
