<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Nodes\DispatchStatement;
use Domain\Scripts\Language\Nodes\IfStatement;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;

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
        $this->assertInstanceOf(IfStatement::class, $branch);
        $this->assertInstanceOf(DispatchStatement::class, $branch->then[0]);
        $this->assertSame(['inboxId', 'body'], array_keys($branch->then[0]->arguments));
        $this->assertCount(1, $branch->otherwise);
    }

    public function test_the_classic_mistakes_are_refused_with_their_line(): void
    {
        $mistakes = [
            "ON PromptSubmitted\n  YIELD \"No end.\"\n",
            "ON Nowhere\nEND\n",
            "ELSE\n",
            "ON STOP\n  YIELD unquoted\nEND\n",
            "ON STOP\n  REQUIRE hook.tool ==\nEND\n",
            "ON STOP\n  IF a\n IF b\n IF c\n IF d\n IF e\n END\n END\n END\n END\n END\nEND\n",
        ];

        foreach ($mistakes as $source) {
            $this->assertThrows(fn () => ScriptParser::parse($source), ScriptSyntaxError::class);
        }
    }
}
