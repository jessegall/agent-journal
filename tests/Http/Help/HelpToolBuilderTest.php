<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Http\Data\Help\ToolAnswerData;
use App\Http\Data\Help\ToolChoiceData;
use App\Http\Data\Help\ToolFieldData;
use App\Http\Enums\ToolExampleType;
use App\Http\Help\HelpToolBuilder;
use App\Mcp\ToolGroupCollector;
use App\Mcp\Tools\ConfirmTool;
use App\Mcp\ToolSchema;
use Domain\Automation\Actions\SendMessage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Every tool has a page made from the tool itself.
 */
#[TestSubject(HelpToolBuilder::class)]
final class HelpToolBuilderTest extends EngineTestCase
{
    public function test_every_tool_has_a_page_with_what_it_does_and_every_field_of_its_schema(): void
    {
        $this->actor();

        $builder = $this->app->make(HelpToolBuilder::class);
        $count = 0;

        foreach ($this->app->make(ToolGroupCollector::class)->groups() as $group) {
            foreach ($group->tools as $tool) {
                $page = $builder->toolNamed($tool->name())->get();
                $count++;

                $this->assertNotSame('', $page->description, $tool->name());

                $this->assertEqualsCanonicalizing(
                    array_keys(ToolSchema::of($tool)->fields()),
                    array_column($page->fields, 'name'),
                );

                $this->assertSame([], self::emptyFieldsOf($page->fields), $tool->name());
            }
        }

        $this->assertGreaterThan(100, $count);
    }

    public function test_every_tool_of_the_journal_shows_what_it_gives_back(): void
    {
        $this->actor();

        $builder = $this->app->make(HelpToolBuilder::class);

        $silent = [];

        foreach ($this->app->make(ToolGroupCollector::class)->groups() as $group) {
            foreach ($group->tools as $tool) {
                $answer = $builder->toolNamed($tool->name())->get()->answer;

                if (! $tool instanceof ConfirmTool && $answer->filter(self::saysSomething(...))->isEmpty()) {
                    $silent[] = $tool->name();
                }
            }
        }

        $this->assertSame([], $silent, 'Record them with composer tools:answers');
    }

    public function test_an_answer_keeps_its_order_and_says_which_fields_may_be_missing(): void
    {
        $this->actor();

        $answer = $this->app->make(HelpToolBuilder::class)->toolNamed('tasks_create')->get()->answer->get();
        $fields = array_column($answer->fields, null, 'name');

        $this->assertSame('id', array_key_first($fields));
        $this->assertTrue($fields['id']->mark->isEmpty());
        $this->assertSame('01J…', $fields['id']->example->get()->text);
        $this->assertContains('testing', $fields['status']->values);

        $answer = $this->app->make(HelpToolBuilder::class)->toolNamed('task_overview')->get()->answer->get();
        $outcome = array_column($answer->fields, null, 'name')['outcome'];

        $this->assertSame(__('core.http.help.tool_field.may_miss'), $outcome->mark->get());
    }

    public function test_the_required_fields_come_first_with_their_limits_and_values(): void
    {
        $this->actor();

        $fields = array_column($this->fieldsOf('tasks_create'), null, 'name');

        $this->assertSame(['title', 'brief'], array_slice(array_keys($fields), 0, 2));
        $this->assertTrue($fields['title']->isRequired);
        $this->assertSame('number, 0 to 50', $fields['priority']->typeLabel);
        $this->assertSame('0', $fields['priority']->example->get()->text);
        $this->assertSame(ToolExampleType::Literal, $fields['priority']->example->get()->type);
        $this->assertSame(ToolExampleType::Words, $fields['title']->example->get()->type);
    }

    public function test_a_field_with_allowed_values_shows_the_first_in_its_example(): void
    {
        $this->actor();

        $status = array_column($this->fieldsOf('tasks_update'), null, 'name')['status'];

        $this->assertContains('testing', $status->values);
        $this->assertSame($status->values[0], $status->example->get()->text);
        $this->assertSame(ToolExampleType::Value, $status->example->get()->type);
    }

    public function test_an_automation_names_its_action_among_the_allowed_values_and_the_shapes_of_its_trigger(): void
    {
        $this->actor();

        $fields = array_column($this->fieldsOf('automations_create'), null, 'name');
        $actions = array_map(static fn (ToolChoiceData $shape): string => $shape->label, $fields['action']->choices);
        $keys = array_column($fields['action']->choices[0]->fields, null, 'name')['key'];
        $shapes = array_map(static fn (ToolChoiceData $shape): string => $shape->label, $fields['trigger']->choices);

        $this->assertContains(SendMessage::KEY, $keys->values);
        $this->assertContains('tasks.create', $actions);
        $this->assertContains('said', $shapes);
        $this->assertContains('check', $shapes);
    }

    public function test_a_check_shows_its_large_limits_and_short_examples(): void
    {
        $this->actor();

        $trigger = array_column($this->fieldsOf('automations_create'), null, 'name')['trigger'];
        $hasCommand = static fn (ToolChoiceData $shape): bool => $shape->label === 'check';
        $fields = array_column(array_find($trigger->choices, $hasCommand)->fields, null, 'name');

        $typeLabel = __('core.http.help.tool_type.text').__('core.http.help.tool_type.at_most', ['count' => '4,000']);

        $this->assertSame($typeLabel, $fields['command']->typeLabel);

        $this->assertStringStartsWith(
            $fields['target']->example->get()->text.':',
            __('automation.check.mcp.target'),
        );
    }

    public function test_another_tool_in_a_description_is_a_link_to_its_page(): void
    {
        $this->actor();

        $page = $this->app->make(HelpToolBuilder::class)->toolNamed('processes_start')->get();

        $this->assertStringContainsString(route('help.tools.show', 'processes_read'), $page->description);
    }

    public function test_a_name_no_tool_has_gives_the_closest_ones(): void
    {
        $this->actor();

        $missing = $this->app->make(HelpToolBuilder::class)->missing('tasks_creat');

        $this->assertSame('tasks_create', $missing->similar[0]->name);
        $this->assertCount(3, $missing->similar);
    }

    /**
     * The fields on the page of the tool with the name.
     *
     * @return list<ToolFieldData>
     */
    private function fieldsOf(string $name): array
    {
        return $this->app->make(HelpToolBuilder::class)->toolNamed($name)->get()->fields;
    }

    /**
     * Whether the answer has fields, or an example of the text it is.
     */
    private static function saysSomething(ToolAnswerData $answer): bool
    {
        return $answer->fields !== [] || $answer->example->isDefined();
    }

    /**
     * The names of the fields that do not say what they hold, also those inside others.
     *
     * @param  list<ToolFieldData>  $fields
     * @return list<string>
     */
    private static function emptyFieldsOf(array $fields): array
    {
        $empty = [];

        foreach ($fields as $field) {
            if ($field->typeLabel === '') {
                $empty[] = $field->name;
            }

            array_push($empty, ...self::emptyFieldsOf($field->fields));

            foreach ($field->choices as $choice) {
                array_push($empty, ...self::emptyFieldsOf($choice->fields));
            }
        }

        return $empty;
    }
}
