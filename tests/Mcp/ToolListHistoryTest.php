<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Mcp\Data\ToolDescriptionData;
use App\Mcp\ToolListHistory;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\Cache;
use Laravel\Mcp\Server\Tool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolListHistory::class)]
final class ToolListHistoryTest extends EngineTestCase
{
    /**
     * A tool with inputs.
     */
    private const string TOOL = 'messages_create';

    public function test_every_tool_has_a_version_and_is_built_only_once(): void
    {
        $history = $this->app->make(ToolListHistory::class);
        $versions = $history->toolVersions();
        $built = [];

        $this->app->resolving(Tool::class, static function (Tool $tool) use (&$built): void {
            $built[] = $tool::class;
        });

        $this->assertArrayHasKey(ReadOverviewTool::NAME, $versions);
        $this->assertNotSame($versions[self::TOOL], $versions[ReadOverviewTool::NAME]);
        $this->assertSame($versions, $this->app->make(ToolListHistory::class)->toolVersions());
        $this->assertSame([], $built);
    }

    public function test_a_tool_a_domain_adds_makes_another_version_of_the_list(): void
    {
        $history = $this->app->make(ToolListHistory::class);

        $history->rememberReadBy('run');

        $read = $history->versionReadBy('run')->get();
        $added = new class extends Tool
        {
            protected string $name = 'plugin_count';

            protected string $description = 'Counts the words of a text.';
        };

        $index = $this->createStub(ToolIndex::class);

        $index->method('classes')->willReturn($this->app->make(ToolIndex::class)->classes());
        $index->method('added')->willReturn([$added]);

        $this->app->instance(ToolIndex::class, $index);

        $changed = $this->app->make(ToolListHistory::class);

        $this->assertTrue($history->isCurrent($read));
        $this->assertFalse($changed->isCurrent($read));
        $this->assertArrayHasKey('plugin_count', $changed->toolVersions());
    }

    public function test_a_run_has_the_versions_of_the_list_it_read_last(): void
    {
        $history = $this->app->make(ToolListHistory::class);

        Cache::put('mcp-tools-read:run', 'older');
        Cache::put('mcp-tools-list:older', [self::TOOL => 'older-tool']);

        $this->assertSame([self::TOOL => 'older-tool'], $history->toolVersionsReadBy(new Some('run')));

        $history->rememberReadBy('run');

        $this->assertSame($history->toolVersions(), $history->toolVersionsReadBy(new Some('run')));
        $this->assertSame($history->toolVersions(), $history->toolVersionsReadBy(new Some('another')));
        $this->assertSame($history->toolVersions(), $history->toolVersionsReadBy(new None()));
    }

    public function test_the_changes_since_a_version_name_only_the_inputs_that_differ(): void
    {
        $history = $this->app->make(ToolListHistory::class);
        $tool = $this->app->make(CreateMessageTool::class);
        $now = $history->toolVersions()[self::TOOL];

        Cache::put('mcp-tool:older', ['purpose' => $tool->description(), 'inputs' => ['subject' => 'string']]);

        $changes = implode("\n", $history->changesSince(self::TOOL, 'older'));

        $this->assertStringContainsString(__('core.mcp.tool_changes.input_gone', ['input' => 'subject']), $changes);
        $this->assertStringContainsString('requestsAnswer', $changes);
        $this->assertStringNotContainsString($tool->description(), $changes);
        $this->assertSame([], $history->changesSince(self::TOOL, 'never kept'));
        $this->assertNotSame('older', $now);
    }

    public function test_a_description_names_what_is_new_gone_and_different(): void
    {
        $older = new ToolDescriptionData('Sends.', ['to' => 'string', 'body' => 'string', 'subject' => 'string']);
        $newer = new ToolDescriptionData('Sends now.', ['to' => 'string', 'body' => 'string: Text', 'answer' => 'boolean']);

        $this->assertSame([
            __('core.mcp.tool_changes.purpose_changed', ['purpose' => 'Sends now.']),
            __('core.mcp.tool_changes.input_changed', ['input' => 'body', 'text' => 'string: Text']),
            __('core.mcp.tool_changes.input_new', ['input' => 'answer', 'text' => 'boolean']),
            __('core.mcp.tool_changes.input_gone', ['input' => 'subject']),
        ], $newer->changesSince($older));
        $this->assertSame([], $newer->changesSince($newer));
    }
}
