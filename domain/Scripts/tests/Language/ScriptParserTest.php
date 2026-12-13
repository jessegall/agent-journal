<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Grammar\Nodes\AndNode;
use Domain\Scripts\Language\Grammar\Nodes\ComparisonNode;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\DispatchNode;
use Domain\Scripts\Language\Grammar\Nodes\IfNode;
use Domain\Scripts\Language\Grammar\Nodes\NotNode;
use Domain\Scripts\Language\Grammar\Nodes\OrNode;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Language\ScriptValidator;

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

        $this->assertCount(100, $examples);
    }

    public function test_a_handler_reads_its_trigger_and_nested_statements(): void
    {
        $source = <<<'SCRIPT'
            # A comment.
            ON EVENT Domain.Core.Inboxes.Events.MessageCreated
              IF event.inboxId == "handover" AND NOT (event.number == 1 OR event.number == 2)
                DISPATCH Domain.Core.Inboxes.Commands.CreateMessage.CreateMessageCommand(inboxId: event.inboxId, body: "Seen, thanks.")
              ELSE
                YIELD "Nothing to do."
              END
            END
            SCRIPT;

        $handler = ScriptParser::parse($source)->handlers[0];
        $branch = $handler->statements[0];

        $this->assertTrue($handler->isEvent);
        $this->assertSame('Domain\Core\Inboxes\Events\MessageCreated', $handler->trigger);
        $this->assertInstanceOf(IfNode::class, $branch);
        $this->assertInstanceOf(DispatchNode::class, $branch->then[0]);
        $this->assertSame(['inboxId', 'body'], array_column($branch->then[0]->arguments, 'name'));
        $this->assertCount(1, $branch->otherwise);
    }

    public function test_and_binds_before_or_and_not_before_both(): void
    {
        $condition = $this->conditionOf('NOT a == 1 AND b OR c != "x"');

        $this->assertInstanceOf(OrNode::class, $condition);
        $this->assertInstanceOf(AndNode::class, $condition->conditions[0]);
        $this->assertInstanceOf(NotNode::class, $condition->conditions[0]->conditions[0]);
        $this->assertInstanceOf(ComparisonNode::class, $condition->conditions[1]);
        $this->assertFalse($condition->conditions[1]->expectsEqual);
    }

    public function test_an_operand_is_a_field_or_the_value_it_writes(): void
    {
        $this->assertSame('a"b', $this->conditionOf('"a\"b"')->value);
        $this->assertSame(-1.5, $this->conditionOf('-1.5')->value);
        $this->assertTrue($this->conditionOf('true')->value);
        $this->assertNull($this->conditionOf('null')->value);
        $this->assertSame(['hook', 'prompt', 'text'], $this->conditionOf('hook.prompt.text')->path);
    }

    public function test_the_values_of_a_command_stand_on_several_lines(): void
    {
        $source = "ON STOP\n  DISPATCH Some.Command(\n    title: \"One, two\",\n    count: 2,\n  )\nEND";
        $handler = ScriptParser::parse($source)->handlers[0];
        $dispatch = $handler->statements[0];

        $this->assertInstanceOf(DispatchNode::class, $dispatch);
        $this->assertSame(['title', 'count'], array_column($dispatch->arguments, 'name'));
        $this->assertSame(4, $dispatch->arguments[1]->position->line);
        $this->assertSame(6, $handler->endLine);
    }

    public function test_the_validator_gives_every_problem_with_its_line(): void
    {
        $source = "ON EVENT No.Such.Event\n  IF task.id\n    RUN some.key\n  END\n  DISPATCH No.Command()\nEND";
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        $this->assertSame([1, 2, 3, 5], array_column($problems, 'scriptLine'));
    }

    public function test_the_classic_mistakes_are_refused_with_their_line(): void
    {
        $mistakes = [
            1 => "ON PromptSubmitted\n  YIELD \"No end.\"\n",
            2 => "\nON Nowhere\nEND\n",
            3 => "\n\nELSE\n",
            4 => "\n\nON STOP\n  YIELD unquoted\nEND\n",
            5 => "\n\n\nON STOP\n  REQUIRE hook.tool ==\nEND\n",
            6 => "ON STOP\n  IF a\n IF b\n IF c\n IF d\n IF e\n END\n END\n END\n END\n END\nEND\n",
            7 => "ON STOP\n\n\n\n\n\n  REQUIRE (a == 1\nEND\n",
            8 => "ON STOP\n\n\n\n\n\n\n  DISPATCH Some.Command(title)\nEND\n",
            9 => "ON STOP\n\n\n\n\n\n\n\n  YIELD \"Done.\" # note\nEND\n",
        ];

        $this->assertSame(array_keys($mistakes), array_values(array_map($this->refusedLineOf(...), $mistakes)));
    }

    /**
     * The line a script is refused at.
     */
    private function refusedLineOf(string $source): int
    {
        try {
            ScriptParser::parse($source);
        } catch (ScriptSyntaxError $error) {
            return $error->scriptLine;
        }

        $this->fail($source);
    }

    /**
     * The condition a text writes after IF.
     */
    private function conditionOf(string $text): ConditionNode
    {
        $statement = ScriptParser::parse("ON STOP\n  IF {$text}\n  END\nEND")->handlers[0]->statements[0];

        $this->assertInstanceOf(IfNode::class, $statement);

        return $statement->condition;
    }
}
