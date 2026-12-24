<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PluginToolDescription::class)]
#[Tests(PluginManifest::class)]
final class PluginManifestToolsTest extends EngineTestCase
{
    private const array COUNT = [
        'id' => 'count',
        'title' => 'Count words',
        'description' => 'Counts the words of a text.',
        'input' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string']]],
        'runs' => 'now',
        'command' => ['sh', 'tools/count.sh', '{input}'],
    ];

    private const array CHECK = [
        ...self::COUNT,
        'id' => 'check',
        'runs' => 'process',
        'command' => ['commandments', 'check', '{project}'],
    ];

    public function test_a_plugin_declares_tools_with_its_key_before_their_names(): void
    {
        $tools = PluginManifest::fromJson(self::manifestWith([self::COUNT, self::CHECK]))->tools;

        $this->assertSame(['words_count', 'words_check'], array_column($tools, 'name'));
        $this->assertSame(PluginToolRun::Process, $tools[1]->runs);
        $this->assertSame(self::COUNT['input'], $tools[0]->input);
    }

    /**
     * @return array<string, array{list<mixed>, array<string, mixed>}>
     */
    public static function refusedTools(): array
    {
        return [
            'an unknown field' => [[[...self::COUNT, 'network' => true]], []],
            'a name of another shape' => [[[...self::COUNT, 'id' => 'Count Words']], []],
            'a name that is too long' => [[[...self::COUNT, 'id' => 'a'.str_repeat('b', 39)]], ['key' => 'a-very-long-key']],
            'no words' => [[[...self::COUNT, 'description' => ' ']], []],
            'fields that are no object' => [[[...self::COUNT, 'input' => ['type' => 'string']]], []],
            'no command' => [[[...self::COUNT, 'command' => []]], []],
            'the project in a tool that runs now' => [[[...self::COUNT, 'command' => ['ls', '{project}']]], []],
            'a check that reads no project' => [[[...self::CHECK, 'command' => ['ls']]], []],
            'a check without a checker' => [[self::CHECK], ['checker' => null]],
            'two of one name' => [[self::COUNT, self::COUNT], []],
            'the older format' => [[self::COUNT], ['manifestVersion' => 1]],
            'no permission' => [[self::COUNT], ['permissions' => ['project.read']]],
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
            'checker' => ['key' => 'code-commandments', 'files' => ['**/*.php']],
            'tools' => $tools,
            ...$fields,
        ]));
    }
}
