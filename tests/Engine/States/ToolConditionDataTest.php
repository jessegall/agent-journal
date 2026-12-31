<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Data\ToolConditionData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolConditionData::class)]
final class ToolConditionDataTest extends EngineTestCase
{
    public function test_a_condition_with_nothing_in_it_holds_for_every_tool(): void
    {
        $everyTool = ToolConditionData::everyTool();

        $this->assertTrue($everyTool->holdsFor(self::callOf(ToolType::Shell, 'Bash')));
        $this->assertTrue($everyTool->holdsFor(self::journalCallOf('tasks_create')));
    }

    public function test_a_condition_of_types_holds_for_those_alone(): void
    {
        $changing = ToolConditionData::ofTypes(ToolType::Write, ToolType::Shell);

        $this->assertTrue($changing->holdsFor(self::callOf(ToolType::Write, 'Edit')));
        $this->assertFalse($changing->holdsFor(self::callOf(ToolType::Read, 'Read')));
    }

    public function test_a_condition_of_journal_tools_holds_for_those_names(): void
    {
        $condition = ToolConditionData::ofJournalTools(['tasks_create']);

        $this->assertTrue($condition->holdsFor(self::journalCallOf('tasks_create')));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('tasks_update')));
        $this->assertFalse($condition->holdsFor(self::callOf(ToolType::Other, 'tasks_create')));
    }

    public function test_a_tool_of_the_journal_is_known_by_its_name_whatever_it_does(): void
    {
        $writing = self::callOf(ToolType::Write, 'mcp__journal__folder_write');
        $writes = ToolConditionData::ofTypes(ToolType::Write);

        $this->assertTrue($writes->holdsFor($writing));
        $this->assertFalse($writes->ofDriver()->holdsFor($writing));
        $this->assertTrue(ToolConditionData::ofJournalTools(['folder_write'])->holdsFor($writing));
        $this->assertTrue(ToolConditionData::everyJournalTool()->holdsFor($writing));
        $this->assertFalse(ToolConditionData::everyJournalTool()->holdsFor(self::callOf(ToolType::Write, 'Edit')));
    }

    public function test_a_condition_can_ask_for_an_input_a_driver_tool_or_a_written_ending(): void
    {
        $sends = ToolConditionData::ofJournalTools(['integration_actions_call']);
        $call = self::journalCallOf('integration_actions_call', ['action' => 'acct/2/read']);
        $account = $sends->withInputBeginning('action', 'acct/');

        $this->assertTrue($account->holdsFor($call));
        $this->assertFalse($sends->withInputBeginning('action', 'acct2/')->holdsFor($call));
        $this->assertTrue($sends->withInputAmong('action', ['acct/2/read'])->holdsFor($call));
        $this->assertFalse($account->holdsFor(self::journalCallOf('integration_actions_call')));

        $driver = ToolConditionData::ofDriverTools(['mcp__other__send']);

        $this->assertTrue($driver->holdsFor(self::callOf(ToolType::Other, 'mcp__other__send')));
        $this->assertFalse($driver->holdsFor(self::callOf(ToolType::Other, 'mcp__other__read')));

        $vue = ToolConditionData::everyTool()->writingEndings(['.vue']);

        $this->assertTrue($vue->holdsFor(self::changeOf('resources/Page.vue')));
        $this->assertFalse($vue->holdsFor(self::changeOf('resources/Page.ts')));
        $this->assertFalse($vue->holdsFor(self::callOf(ToolType::Read, 'Read')));
    }

    public function test_a_condition_leaves_out_what_it_names(): void
    {
        $condition = ToolConditionData::everyTool()
            ->exceptToolSearch()
            ->exceptJournalTools(['messages_read'])
            ->exceptGiven(['messages_create' => 'to'], ['inbox-1', 'inbox:inbox-1']);

        $this->assertFalse($condition->holdsFor(self::callOf(ToolType::Other, 'ToolSearch')->asToolSearch()));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('messages_read')));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('messages_create', ['to' => 'inbox-1'])));

        $this->assertFalse($condition->holdsFor(self::journalCallOf('messages_create', [
            'to' => 'inbox:inbox-1',
            'body' => 'See inbox:inbox-2.',
        ])));

        $this->assertTrue($condition->holdsFor(self::journalCallOf('messages_create', ['to' => 'inbox-2'])));

        $elsewhere = [
            'to' => 'agent-2',
            'body' => 'Passed on from inbox:inbox-1',
            'repliesToMessage' => 'inbox-1',
        ];

        $this->assertTrue($condition->holdsFor(self::journalCallOf('messages_create', $elsewhere)));
        $this->assertTrue($condition->holdsFor(self::journalCallOf('messages_create', ['to' => ['inbox-1']])));
        $this->assertTrue($condition->holdsFor(self::journalCallOf('messages_create', ['to' => 'agent:inbox-1'])));
        $this->assertTrue($condition->holdsFor(self::journalCallOf('tasks_create', ['task' => 'inbox-1'])));
        $this->assertTrue($condition->holdsFor(self::callOf(ToolType::Shell, 'Bash')));
    }

    public function test_a_condition_for_one_record_leaves_the_same_tool_free_for_another(): void
    {
        $condition = ToolConditionData::ofJournalTools(['roles_assign'])->onlyGiven(['task-1', 'task-2']);

        $this->assertTrue($condition->holdsFor(self::journalCallOf('roles_assign', ['task' => 'task-1'])));
        $this->assertTrue($condition->holdsFor(self::journalCallOf('roles_assign', ['task' => 'task:task-2'])));
        $this->assertTrue($condition->holdsFor(self::journalCallOf('roles_assign', ['tasks' => ['task-3', 'task-2']])));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('roles_assign', ['task' => 'task-3'])));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('roles_assign', ['task' => 'another-task-1'])));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('roles_assign')));
        $this->assertFalse($condition->holdsFor(self::journalCallOf('tasks_read', ['task' => 'task-1'])));
    }

    public function test_a_condition_with_folders_holds_only_for_a_change_outside_them(): void
    {
        $condition = ToolConditionData::ofTypes(ToolType::Write)->changingOutside(['src', 'docs']);

        $this->assertFalse($condition->holdsFor(self::changeOf('src/Order.java')));
        $this->assertFalse($condition->holdsFor(self::callOf(ToolType::Write, 'Edit')));
        $this->assertTrue($condition->holdsFor(self::changeOf('docs/a.md', 'pom.xml')));
        $this->assertSame('pom.xml', $condition->fileOutsideIn(self::changeOf('docs/a.md', 'pom.xml'))->get());
    }

    public function test_a_stored_condition_reads_back_the_same(): void
    {
        $condition = ToolConditionData::ofTypes(ToolType::Write, ToolType::Journal)
            ->exceptToolSearch()
            ->exceptJournalTools(['messages_read'])
            ->exceptGiven(['messages_create' => 'to'], ['inbox-1'])
            ->onlyGiven(['task-1'])
            ->changingOutside(['src']);

        $stored = json_decode($condition->toJson(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame($condition->toArray(), ToolConditionData::from($stored)->toArray());
    }

    /**
     * A request for the tool.
     */
    private static function callOf(ToolType $type, string $name): HookCall
    {
        return new HookCall('PreToolUse', [], $type, toolName: new Some($name));
    }

    /**
     * A request for the tool of the journal with the input.
     *
     * @param  string  $name
     * @param  array<string, list<string>|string>  $input
     * @return HookCall
     */
    private static function journalCallOf(string $name, array $input = []): HookCall
    {
        return new HookCall(
            'PreToolUse',
            ['tool_input' => $input],
            ToolType::Journal,
            toolName: new Some("mcp__journal__{$name}"),
        );
    }

    /**
     * A request to change the files.
     */
    private static function changeOf(string ...$files): HookCall
    {
        return new HookCall(
            'PreToolUse',
            [],
            ToolType::Write,
            targetFiles: array_values($files),
            toolName: new Some('Edit'),
        );
    }
}
