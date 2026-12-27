<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\ToolListHistory;
use App\Mcp\Tools\ReadToolDescriptionTool;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\States\LoadedToolsState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LoadedToolsState::class)]
final class LoadedToolsStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The tool that changes.
     */
    private const string CHANGED = 'messages_create';

    /**
     * An input the older version of that tool had.
     */
    private const string OLD_INPUT = 'subject';

    /**
     * The run that read the older list.
     */
    private const string OLD_RUN = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private string $agentId;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->agentId = $this->agentActor()->actorId();
    }

    public function test_a_session_that_loaded_an_older_version_gets_once_what_changed_in_that_tool_alone(): void
    {
        $this->readOlderList();
        $this->loadTools([self::CHANGED, ReadOverviewTool::NAME]);

        $notice = $this->startTurn()->context->get();

        $this->assertStringContainsString(self::CHANGED, $notice);
        $this->assertStringContainsString(
            __('core.mcp.tool_changes.input_gone', ['input' => self::OLD_INPUT]),
            $notice,
        );
        $this->assertStringNotContainsString(ReadOverviewTool::NAME, $notice);
        $this->assertTrue($this->startTurn()->context->isEmpty());
    }

    public function test_a_session_whose_tools_did_not_change_gets_no_notice(): void
    {
        $this->loadTools([self::CHANGED, ReadOverviewTool::NAME]);

        $this->assertTrue($this->startTurn()->context->isEmpty());
    }

    public function test_a_changed_tool_the_session_never_loaded_is_not_named(): void
    {
        $this->readOlderList();
        $this->loadTools([ReadOverviewTool::NAME]);

        $this->assertTrue($this->startTurn()->context->isEmpty());
    }

    public function test_a_tool_the_session_used_counts_as_loaded(): void
    {
        $this->readOlderList();
        $this->useTool(self::CHANGED);

        $this->assertStringContainsString(self::CHANGED, $this->startTurn()->context->get());
    }

    public function test_using_a_tool_does_not_hide_that_its_loaded_description_is_older(): void
    {
        $this->readOlderList();
        $this->loadTools([self::CHANGED]);
        $this->app->make(ToolListHistory::class)->rememberReadBy(self::OLD_RUN);
        $this->useTool(self::CHANGED);

        $this->assertStringContainsString(self::CHANGED, $this->startTurn()->context->get());
    }

    public function test_loading_a_tool_again_does_not_hide_its_change_as_the_session_keeps_the_older_description(): void
    {
        $this->readOlderList();
        $this->loadTools([self::CHANGED]);
        $this->app->make(ToolListHistory::class)->rememberReadBy(self::OLD_RUN);
        $this->loadTools([self::CHANGED]);

        $this->assertStringContainsString(self::CHANGED, $this->startTurn()->context->get());
    }

    #[DataProvider('startsWithoutDescriptions')]
    public function test_a_session_that_starts_without_descriptions_gets_no_notice_of_what_was_loaded_before(
        string $source,
    ): void {
        $this->readOlderList();
        $this->loadTools([self::CHANGED]);
        $this->hook(['hook_event_name' => 'SessionStart', 'source' => $source]);

        $this->assertTrue($this->startTurn()->context->isEmpty());
    }

    public function test_a_session_that_goes_on_still_gets_the_notice(): void
    {
        $this->readOlderList();
        $this->loadTools([self::CHANGED]);
        $this->hook(['hook_event_name' => 'SessionStart', 'source' => 'resume']);

        $this->assertStringContainsString(self::CHANGED, $this->startTurn()->context->get());
    }

    public function test_a_change_whose_older_version_is_gone_only_names_the_tool(): void
    {
        $this->readOlderList();
        $this->loadTools([self::CHANGED]);
        Cache::forget('mcp-tool:older-tool');

        $expected = __('agents.prompts.tools_changed_names', [
            'names' => self::CHANGED,
            'tool' => ReadToolDescriptionTool::NAME,
        ]);

        $this->assertSame($expected, $this->startTurn()->context->get());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function startsWithoutDescriptions(): iterable
    {
        yield 'a new session' => ['startup'];
        yield 'a cleared one' => ['clear'];
        yield 'a compacted one, which loads its tools anew' => ['compact'];
    }

    // ----------[ Internals ]----------

    /**
     * Has the run read a list in which the changing tool was described otherwise and every other as now.
     */
    private function readOlderList(): void
    {
        $versions = $this->app->make(ToolListHistory::class)->toolVersions();

        Cache::put('mcp-tools-read:'.self::OLD_RUN, 'older');
        Cache::put('mcp-tools-list:older', [...$versions, self::CHANGED => 'older-tool']);
        Cache::put('mcp-tool:older-tool', ['purpose' => 'Sends.', 'inputs' => [self::OLD_INPUT => 'string']]);
    }

    /**
     * Loads the tools with the search of Claude.
     *
     * @param  list<string>  $tools
     */
    private function loadTools(array $tools): void
    {
        $this->hook([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'ToolSearch',
            'tool_response' => ['matches' => array_map(self::named(...), $tools)],
        ]);
    }

    /**
     * Uses the tool of the journal.
     */
    private function useTool(string $tool): void
    {
        $this->hook(['hook_event_name' => 'PostToolUse', 'tool_name' => self::named($tool)]);
    }

    /**
     * Starts a turn and gives what the agent is told with it.
     */
    private function startTurn(): HookResponse
    {
        return $this->hook(['hook_event_name' => 'UserPromptSubmit', 'prompt' => 'Go on.']);
    }

    /**
     * What the states of the agent answer the hook of its Claude session.
     *
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function hook(array $payload): HookResponse
    {
        $call = new HookProtocol()->callOf($payload)->fromRun(self::OLD_RUN);

        return $this->dispatch(new ListenHookCommand($this->agentId, $call));
    }

    /**
     * The tool as a driver names it.
     */
    private static function named(string $tool): string
    {
        return "mcp__journal__{$tool}";
    }
}
