<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\ToolInputReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolInputReader::class)]
final class ToolInputReaderTest extends EngineTestCase
{
    public function test_each_input_says_its_type_whether_it_is_required_its_limits_and_what_it_is_for(): void
    {
        $inputs = new ToolInputReader()->inputsOf([
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string', 'maxLength' => 80, 'description' => 'The name.'],
                'version' => ['type' => 'integer', 'minimum' => 1],
            ],
            'required' => ['version'],
        ]);

        $required = __('core.mcp.tool_changes.input_required');

        $this->assertSame([
            'title' => 'string, maxLength 80: The name.',
            'version' => "integer, {$required}, minimum 1",
        ], $inputs);
    }

    public function test_the_fields_of_a_choice_stand_under_the_one_value_only_it_allows(): void
    {
        $inputs = new ToolInputReader()->inputsOf([
            'properties' => [
                'trigger' => [
                    'anyOf' => [
                        [
                            'type' => 'object',
                            'properties' => [
                                'type' => ['type' => 'string', 'enum' => ['check']],
                                'command' => ['type' => 'string'],
                            ],
                            'additionalProperties' => false,
                        ],
                        ['type' => 'object', 'properties' => ['days' => ['type' => 'array', 'items' => ['type' => 'integer']]]],
                    ],
                ],
                'process' => ['anyOf' => [['type' => 'integer'], ['type' => 'string']]],
            ],
        ]);

        $this->assertSame([
            'trigger',
            'trigger[check].type',
            'trigger[check].command',
            'trigger[2].days',
            'trigger[2].days[]',
            'process',
            'process[1]',
            'process[2]',
        ], array_keys($inputs));

        $this->assertSame('integer', $inputs['trigger[2].days[]']);
        $this->assertSame('string', $inputs['process[2]']);
    }

    public function test_a_tool_without_inputs_has_none(): void
    {
        $this->assertSame([], new ToolInputReader()->inputsOf(['type' => 'object', 'properties' => []]));
    }
}
