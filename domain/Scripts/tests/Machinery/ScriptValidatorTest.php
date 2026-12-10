<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Machinery;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\ScriptCatalogue;
use App\Messages\Events\MessageDeliveryChanged;
use App\Messages\Events\MessageRead;
use Domain\Scripts\Contracts\ScriptValidator as ScriptValidatorContract;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\TextOperand;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Support\Rehearsal\ScriptEventFactory;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Scripts\Support\ScriptValidator;
use Domain\Scripts\Tests\Fixtures\ExampleScriptKeyword;
use Domain\Scripts\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsMachinery(ScriptValidator::class)]
final class ScriptValidatorTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_stop_branch_uses_one_compiled_graph_with_named_ports(): void
    {
        $source = ScriptSource::fromDefinitions(<<<'SCRIPT'
ON STOP
IF workspace.dirty
  RUN tests
  YIELD "Check the results before committing."
END
END
SCRIPT, ['tests' => [
            'executable' => '/usr/local/bin/composer',
            'arguments' => ['test:affected'],
            'directory' => 'workspace',
            'effects' => ['read', 'test'],
            'timeout_seconds' => 600,
        ]]);

        $validation = $this->app->make(ScriptValidatorContract::class)->validate($source);

        $this->assertSame([], $validation->diagnostics);
        $this->assertNotNull($validation->compiled);
        $compiled = $validation->compiled;
        $this->assertSame('line-2', $compiled->handlers['STOP']->entry);
        $this->assertSame([
            'true' => 'line-3',
            'false' => 'final-checks',
            'failure' => 'return-policy',
        ], $compiled->instructions['line-2']->successors);
        $this->assertSame(['returned' => 'return-policy'], $compiled->instructions['line-4']->successors);
    }

    public function test_conditions_compile_with_separate_handlers_and_keep_their_flow(): void
    {
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Processes.Events.ProcessOutputNumbered
              IF EVENT.owner.id == "agent" AND (event.number != -1 OR NOT event.number == 2)
                YIELD "Review."
              ELSE
                YIELD "Continue."
              END
            END

            ON StopRequested
              REQUIRE hook.stop.isAfterRefusedStop == true OR hook.stop.isAfterRefusedStop == false
            END

            ON PromptSubmitted
              REQUIRE hook.prompt.nativePromptId != null
            END
            SCRIPT);

        $compiled = $this->app->make(ScriptValidatorContract::class)->validate($source)->compiled;
        $this->assertInstanceOf(CompiledScript::class, $compiled);
        $saved = CompiledScript::from($compiled->toArray());

        $this->assertCount(3, $saved->handlers);
        $this->assertSame('line-3', $saved->instructions['line-2']->successors['true']);
        $this->assertSame('line-5', $saved->instructions['line-2']->successors['false']);
        $this->assertSame($compiled->instructions['line-2']->label(), $saved->instructions['line-2']->label());
    }

    public function test_condition_precedence_and_validation_select_the_rehearsed_branch(): void
    {
        $trigger = 'EVENT Core.Messages.Events.MessageRead';
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Messages.Events.MessageRead
              REQUIRE event.inboxId != "ignored"
              IF event.reader.id == "first" OR event.reader.id == "second" AND NOT event.messageId == "blocked"
                YIELD "match"
              ELSE
                YIELD "miss"
              END
            END
            SCRIPT);

        $compiled = $this->app->make(ScriptValidatorContract::class)->validate($source)->compiled;
        $this->assertInstanceOf(CompiledScript::class, $compiled);
        $execution = $this->app->make(ScriptMomentExecution::class);
        $factory = $this->app->make(ScriptEventFactory::class);

        $cases = [
            ['first', 'blocked', 'active', 'match'],
            ['second', 'blocked', 'active', 'miss'],
            ['second', 'other', 'active', 'match'],
            ['first', 'other', 'ignored', null],
        ];

        foreach ($cases as [$reader, $message, $inbox, $guidance]) {
            $step = new ScriptScenarioStep($trigger)->withPayloadFields([
                'reader' => ['type' => 'agent', 'id' => $reader],
                'messageId' => $message,
                'inboxId' => $inbox,
            ]);
            $run = $execution->dispatches($compiled, $trigger, $factory->event($step));
            $this->assertSame([], iterator_to_array($run));
            $this->assertSame($guidance, $run->getReturn());
        }
    }

    #[DataProvider('invalidScripts')]
    public function test_invalid_scripts_have_named_diagnostics_and_no_graph(
        string $source,
        string $code,
        int $line,
        int $column,
    ): void {
        $validation = $this->app->make(ScriptValidatorContract::class)->validate(new ScriptSource($source));

        $this->assertNull($validation->compiled);
        $diagnostic = $validation->diagnostics[0];
        $this->assertSame([$code, $line, $column], [$diagnostic->code, $diagnostic->line, $diagnostic->column]);
        $this->assertGreaterThan(0, $diagnostic->length);
    }

    public static function invalidScripts(): array
    {
        return [
            ["ON PromptSubmitted\n  REQUIRE hook.prompt.missing != null\nEND", 'unknown_member', 2, 11],
            ["ON PromptSubmitted\n  REQUIRE hook.prompt.text == 2.5\nEND", 'type_mismatch', 2, 11],
            ["ON PromptSubmitted\n  REQUIRE event.prompt.text == \"review\"\nEND", 'unknown_member', 2, 11],
            ["ON PromptSubmitted\n  REQUIRE hook.prompt.text\nEND", 'non_boolean_member', 2, 11],
            ["ON STOP\n  REQUIRE NOT (workspace.dirty AND)\nEND", 'invalid_form', 2, 11],
            ["ON PromptSubmitted\nEND\nON PromptSubmitted\nEND", 'duplicate_handler', 3, 1],
            ["\xFF", 'invalid_form', 1, 1],
            ['ON STOP'."\n".'  REQUIRE workspace.missing'."\n".'END', 'unknown_member', 2, 11],
            ['ON STOP'."\n".'IF workspace.dirty', 'unclosed_block', 2, 1],
            ['ON STOP'."\n".'RUN missing'."\n".'END', 'unknown_command', 2, 5],
            [
                "ON EVENT Core.Messages.Events.MessageRead\n"
                .'DISPATCH Core.Messages.Commands.ReadMessage.ReadMessageCommand(messageId: event.messageId)'."\nEND",
                'unknown_command',
                2,
                10,
            ],
        ];
    }

    public function test_only_marked_commands_and_events_appear_in_the_script_catalogue(): void
    {
        $catalogue = $this->app->make(ScriptCatalogue::class);
        $this->assertArrayHasKey('Core.Messages.Events.MessageRead', $catalogue->events());
        $this->assertArrayNotHasKey('Core.Messages.Events.MessageDeliveryChanged', $catalogue->events());
        $this->assertArrayHasKey('Core.Messages.Commands.SendMessage.SendMessageCommand', $catalogue->commands());
        $this->assertArrayNotHasKey('Core.Messages.Commands.ReadMessage.ReadMessageCommand', $catalogue->commands());

        $validator = $this->app->make(ScriptValidatorContract::class);
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Messages.Events.MessageDeliveryChanged
                DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: event.inboxId, body: "Read")
            END
            SCRIPT);
        $this->assertNull($validator->validate($source)->compiled);
    }

    public function test_an_unmarked_fact_is_ignored_even_by_a_previously_compiled_event_group(): void
    {
        $validator = $this->app->make(ScriptValidatorContract::class);
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Messages.Events.MessageEvent
                DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: "inbox", body: "Read")
            END
            SCRIPT);
        $compiled = $validator->validate($source)->compiled;
        $this->assertInstanceOf(CompiledScript::class, $compiled);

        $event = new MessageDeliveryChanged('message', 'inbox');
        $execution = $this->app->make(ScriptMomentExecution::class);
        $this->assertNull($execution->eventTrigger($compiled, $event));
        $iterator = $execution->dispatches($compiled, 'EVENT Core.Messages.Events.MessageEvent', $event);
        $actual = iterator_to_array($iterator);
        $this->assertSame([], $actual);
    }

    public function test_rehearsal_cannot_construct_an_unmarked_fact(): void
    {
        $factory = $this->app->make(ScriptEventFactory::class);
        $step = ScriptScenarioStep::from(['trigger' => 'EVENT Core.Messages.Events.MessageDeliveryChanged']);

        $this->expectException(ScriptInputRefused::class);
        $factory->event($step);
    }

    public function test_live_execution_skips_an_unmarked_command_in_a_saved_graph(): void
    {
        $validator = $this->app->make(ScriptValidatorContract::class);
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Messages.Events.MessageRead
                DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: event.inboxId, body: "Read")
            END
            SCRIPT);
        $compiled = $validator->validate($source)->compiled;
        $this->assertInstanceOf(CompiledScript::class, $compiled);
        $saved = $compiled->toArray();
        $saved['instructions']['line-2']['operand']['command'] = 'Core.Messages.Commands.ReadMessage.ReadMessageCommand';
        $older = CompiledScript::from($saved);

        $event = new MessageRead('message', 'inbox', ActorReference::forAgent('reader'));
        $execution = $this->app->make(ScriptMomentExecution::class);
        $actual = iterator_to_array($execution->dispatches($older, 'EVENT Core.Messages.Events.MessageRead', $event));
        $this->assertSame([], $actual);
    }

    public function test_an_external_text_statement_uses_the_same_parser(): void
    {
        $this->app->make(ScriptKeywordRegistry::class)->registerOwned('Review', ExampleScriptKeyword::definition());
        $this->mock(DomainAvailability::class)->shouldReceive('isEnabled')->with('Review')->andReturn(true);
        $this->app->make(DomainAvailability::class)->shouldReceive('isEnabled')->with('Core')->andReturn(true);
        $source = new ScriptSource("ON STOP\nNOTE \"Retain \\\"évidence\\\".\"\nEND");

        $validation = $this->app->make(ScriptValidatorContract::class)->validate($source);

        $this->assertSame([], $validation->diagnostics);
        $this->assertNotNull($validation->compiled);
        $step = $validation->compiled->instructions['line-2'];
        $this->assertSame('NOTE', $step->keyword);
        $this->assertEquals(new TextOperand('Retain "évidence".'), $step->operand);
    }
}
