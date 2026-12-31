<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginToolDescription::class)]
final class PluginToolDescriptionTest extends EngineTestCase
{
    private const array COUNT = [
        'id' => 'count',
        'title' => 'Count words',
        'description' => 'Counts the words of a text.',
        'input' => [
            'type' => 'object',
            'properties' => ['text' => ['type' => 'string']],
        ],
        'runs' => 'now',
        'command' => ['sh', 'tools/count.sh', '{input}'],
    ];

    private const array EXPLAIN = [
        ...self::COUNT,
        'id' => 'explain',
        'input' => [
            'type' => 'object',
            'properties' => ['places' => [
                'type' => 'array',
                'items' => ['type' => 'string'],
            ]],
        ],
        'command' => ['sh', 'tools/explain.sh', '{input}', '{files}'],
        'files' => 'places',
    ];

    private const array PROCESS = [
        ...self::COUNT,
        'id' => 'check',
        'runs' => 'process',
        'command' => ['lines', 'scan', '{project}'],
    ];

    private const array READS_NAMED = ['permissions' => ['tools.run', 'project.read-named']];

    public function test_a_plugin_declares_tools_with_its_key_before_their_names(): void
    {
        $tools = PluginManifest::fromJson(self::manifestWith([self::COUNT, self::PROCESS]))->tools;

        $this->assertSame(['words_count', 'words_check'], array_column($tools, 'name'));
        $this->assertSame(PluginToolRun::Process, $tools[1]->runs);
        $this->assertSame(self::COUNT['input'], $tools[0]->input);
    }

    public function test_the_fields_of_a_tool_may_hold_lists_choices_and_other_fields(): void
    {
        $input = [
            'type' => 'object',
            'properties' => [
                'paths' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'maxItems' => 20,
                ],
                'level' => [
                    'type' => 'string',
                    'enum' => ['low', 'high'],
                    'default' => 'low',
                ],
                'range' => [
                    'type' => 'object',
                    'properties' => ['from' => [
                        'type' => 'integer',
                        'minimum' => 1,
                    ]],
                ],
            ],
            'required' => ['paths'],
            'additionalProperties' => false,
        ];

        $tools = PluginManifest::fromJson(self::manifestWith([[
            ...self::COUNT,
            'input' => $input,
        ]]))->tools;

        $this->assertSame($input, $tools[0]->input);
    }

    public function test_a_tool_that_runs_now_names_the_field_with_the_files_it_reads(): void
    {
        $manifest = self::manifestWith([self::EXPLAIN, self::COUNT], self::READS_NAMED);
        $tools = PluginManifest::fromJson($manifest)->tools;

        $this->assertSame('places', $tools[0]->filesField->get());
        $this->assertTrue($tools[1]->filesField->isEmpty());
    }

    /**
     * @return array<string, array{list<mixed>, array<string, mixed>}>
     */
    public static function refusedTools(): array
    {
        return [
            'an unknown field' => [
                [[
                    ...self::COUNT,
                    'network' => true,
                ]],
                [],
            ],
            'a name of another shape' => [
                [[
                    ...self::COUNT,
                    'id' => 'Count Words',
                ]],
                [],
            ],
            'a name that is too long' => [
                [[
                    ...self::COUNT,
                    'id' => 'a'.str_repeat('b', 39),
                ]],
                ['key' => 'a-very-long-key'],
            ],
            'no words' => [
                [[
                    ...self::COUNT,
                    'description' => ' ',
                ]],
                [],
            ],
            'fields that are no object' => [
                [[
                    ...self::COUNT,
                    'input' => ['type' => 'string'],
                ]],
                [],
            ],
            'a field with a number as its name' => [[self::withField(['type' => 'string'], '1')], []],
            'a field that is no schema' => [
                [self::withField([
                    'type' => 'object',
                    'properties' => ['deep' => true],
                ])],
                [],
            ],
            'a list that does not say what it holds' => [[self::withField(['type' => 'array'])], []],
            'a list that holds anything' => [
                [self::withField([
                    'type' => 'array',
                    'items' => true,
                ])],
                [],
            ],
            'a word of JSON Schema that is not known' => [
                [self::withField([
                    'type' => 'string',
                    'pattern' => '(',
                ])],
                [],
            ],
            'no command' => [
                [[
                    ...self::COUNT,
                    'command' => [],
                ]],
                [],
            ],
            'the project in a tool that runs now' => [
                [[
                    ...self::COUNT,
                    'command' => ['ls', '{project}'],
                ]],
                [],
            ],
            'a check that reads no project' => [
                [[
                    ...self::PROCESS,
                    'command' => ['ls'],
                ]],
                [],
            ],
            'a check without a checker' => [[self::PROCESS], ['checker' => null]],
            'two of one name' => [[self::COUNT, self::COUNT], []],
            'the older format' => [[self::COUNT], ['manifestVersion' => 1]],
            'no permission' => [[self::COUNT], ['permissions' => ['project.read']]],
            'files without their permission' => [[self::EXPLAIN], []],
            'files its command does not take' => [
                [[
                    ...self::EXPLAIN,
                    'command' => ['sh', '{input}'],
                ]],
                self::READS_NAMED,
            ],
            'files no field names' => [
                [[
                    ...self::COUNT,
                    'command' => ['sh', '{files}'],
                ]],
                self::READS_NAMED,
            ],
            'files in a field that is no list' => [
                [[
                    ...self::EXPLAIN,
                    'input' => self::COUNT['input'],
                    'files' => 'text',
                ]],
                self::READS_NAMED,
            ],
            'files in a plugin that brings its own image' => [
                [self::EXPLAIN],
                [
                    ...self::READS_NAMED,
                    'permissions' => ['tools.run', 'project.read-named', 'checks.run-image'],
                    'checker' => [
                        'image' => 'ghcr.io/someone/recipes@sha256:'.str_repeat('a', 64),
                        'command' => ['recipes', 'check', '{project}'],
                    ],
                ],
            ],
            'files in a check' => [
                [[
                    ...self::EXPLAIN,
                    'runs' => 'process',
                    'command' => ['check', '{project}', '{files}'],
                ]],
                self::READS_NAMED,
            ],
        ];
    }

    /**
     * @param  list<mixed>  $tools
     * @param  array<string, mixed>  $fields
     */
    #[DataProvider('refusedTools')]
    public function test_a_tool_of_another_shape_is_refused(array $tools, array $fields): void
    {
        $this->expectException(PluginRefused::class);

        PluginManifest::fromJson(self::manifestWith($tools, $fields));
    }

    /**
     * The tool with one field of this schema.
     *
     * @param  array<string, mixed>  $schema
     * @param  string  $name
     * @return array<string, mixed>
     */
    private static function withField(array $schema, string $name = 'field'): array
    {
        return [
            ...self::COUNT,
            'input' => [
                'type' => 'object',
                'properties' => [$name => $schema],
            ],
        ];
    }

    /**
     * A manifest with the tools, and these fields in place of its own.
     *
     * @param  list<mixed>  $tools
     * @param  array<string, mixed>  $fields
     * @return string
     */
    private static function manifestWith(array $tools, array $fields = []): string
    {
        return (string) json_encode(array_filter([
            'key' => 'words',
            'version' => '1.0.0',
            'manifestVersion' => 2,
            'protocolVersion' => 1,
            'permissions' => ['tools.run'],
            'checker' => [
                'key' => 'line-counter',
                'files' => ['**/*.php'],
            ],
            'tools' => $tools,
            ...$fields,
        ]));
    }
}
