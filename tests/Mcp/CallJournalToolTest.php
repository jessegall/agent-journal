<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Sessions\Events\ToolRefused;
use App\Mcp\CallJournalTool;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadHelpTool;
use App\Mcp\Tools\ReadProcessTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CallJournalTool::class)]
final class CallJournalToolTest extends EngineTestCase
{
    use SeedsExtensions;
    use SeedsInbox;

    /**
     * A question with one choice that also has a field no choice has.
     */
    private const array QUESTION = [
        'title' => 'Which colour?',
        'context' => 'The door needs paint.',
        'choices' => [
            ['label' => 'Green'],
            [
                'label' => 'Red',
                'votes' => 3,
            ],
        ],
    ];

    public function test_a_tool_of_an_extension_that_was_uninstalled_says_so(): void
    {
        $this->actor();
        $this->keptTool();

        $this->assertMissingBecause('prompts.missing_tool.uninstalled');
    }

    public function test_a_tool_of_an_installed_extension_that_does_not_run_says_it_is_off(): void
    {
        $this->actor();

        $version = $this->keptTool();

        $this->installsList(['box-labels' => $version]);

        $this->assertMissingBecause('prompts.missing_tool.off');
    }

    public function test_a_tool_the_server_does_not_have_says_so_and_is_raised_for_the_run(): void
    {
        $agent = $this->actor();
        $inbox = $this->openInbox('Garden', $agent);

        $this->workInRun($agent, $inbox->id);

        $this->recordEvents();

        $line = __('core.mcp.unavailable_tool', ['tool' => 'shelves_paint']);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'shelves_paint',
                'arguments' => [],
            ],
        ])->assertJsonPath('error.message', $line);

        $this->assertRaised(
            ToolRefused::class,
            static fn (ToolRefused $refused): bool => $refused->toolName === 'shelves_paint' && $refused->reason === $line,
        );
    }

    public function test_an_argument_the_schema_does_not_name_is_refused_by_its_name_and_nothing_changes(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, [
            'title' => 'Fix the socket',
            'brief' => '',
            'status' => 'completed',
        ])->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'status'])]);

        JournalServer::tool(IndexTasksTool::class, ['colour' => 'red'])
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'colour'])]);

        $this->assertDatabaseEmpty('tasks');
    }

    public function test_an_argument_of_another_type_is_refused_with_the_type_it_has_to_be(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, ['title' => ['Fix the socket'], 'brief' => ''])
            ->assertHasErrors([__('core.mcp.misfit_arguments', ['names' => 'title (string)'])]);

        JournalServer::tool(CreateQuestionTool::class, [
            'title' => 'Which colour?',
            'context' => '',
            'choices' => [['label' => ['Green']]],
        ])->assertHasErrors([__('core.mcp.misfit_arguments', ['names' => 'choices.0.label (string)'])]);

        $this->assertDatabaseEmpty('tasks');
        $this->assertDatabaseEmpty('questions');
    }

    public function test_an_argument_with_a_choice_of_types_is_refused_with_all_of_them(): void
    {
        $this->actor();

        JournalServer::tool(ReadProcessTool::class, ['process' => ['17']])
            ->assertHasErrors([__('core.mcp.misfit_arguments', ['names' => 'process (integer or string)'])]);
    }

    public function test_a_required_argument_that_is_left_out_is_named(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, ['title' => 'Fix the socket'])
            ->assertHasErrors([__('core.mcp.missing_arguments', ['names' => 'brief'])]);

        $this->assertDatabaseEmpty('tasks');
    }

    public function test_a_number_written_as_text_and_one_sent_empty_are_taken(): void
    {
        $this->actor();

        JournalServer::tool(IndexTasksTool::class, ['page' => '1', 'page_size' => ''])->assertHasNoErrors();
    }

    public function test_a_wrong_name_for_a_required_argument_is_answered_with_the_right_one(): void
    {
        $this->actor();

        JournalServer::tool(ReadSkillTool::class, ['id' => '01'])->assertHasErrors([
            __('core.mcp.unknown_arguments_for', [
                'tool' => 'skills_read',
                'names' => 'id',
                'required' => 'skill',
            ]),
        ]);
    }

    public function test_a_field_inside_a_list_that_the_schema_does_not_name_is_refused_by_its_path(): void
    {
        $this->actor();

        JournalServer::tool(CreateQuestionTool::class, self::QUESTION)
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'choices.1.votes'])]);

        $this->assertDatabaseEmpty('questions');
    }

    public function test_an_object_without_named_fields_takes_any(): void
    {
        $this->actor();

        JournalServer::tool(CallIntegrationActionTool::class, [
            'action' => 'gone',
            'arguments' => ['city' => 'Delft'],
        ])->assertDontSee('arguments.city');
    }

    public function test_the_refusal_is_raised_for_the_run_that_called_the_tool(): void
    {
        $agent = $this->actor();
        $inbox = $this->openInbox('Garden', $agent);

        $this->workInRun($agent, $inbox->id);

        $this->recordEvents();

        JournalServer::tool(IndexTasksTool::class, ['colour' => 'red'])->assertHasErrors();

        $this->assertRaised(
            ToolRefused::class,
            static fn (ToolRefused $refused): bool => $refused->toolName === 'tasks_index',
        );
    }

    public function test_an_error_a_tool_answers_with_by_itself_is_raised_once_too(): void
    {
        $agent = $this->actor();
        $inbox = $this->openInbox('Garden', $agent);

        $this->workInRun($agent, $inbox->id);

        $this->recordEvents();

        JournalServer::tool(ReadHelpTool::class, ['page' => 'gone'])->assertHasErrors();
        JournalServer::tool(CreateTaskTool::class, [
            'title' => '',
            'brief' => '',
        ])->assertHasErrors();

        $this->assertRaised(
            ToolRefused::class,
            static fn (ToolRefused $refused): bool => $refused->toolName === 'help_read' && $refused->reason !== '',
        );

        $this->assertRaisedTimes(ToolRefused::class, 2);
    }

    public function test_a_call_that_takes_long_goes_in_the_system_log_with_its_time(): void
    {
        $this->actor();

        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        DB::listen(function (): void {
            $this->travel(CallJournalTool::SLOW_SECONDS)->seconds();
        });

        JournalServer::tool(IndexTasksTool::class, [])->assertOk();

        $log->shouldHaveReceived('warning')->withArgs(
            static fn (string $message, array $data): bool => str_contains($message, 'tasks_index')
                && $data['seconds'] >= CallJournalTool::SLOW_SECONDS,
        );
    }

    public function test_a_change_the_database_keeps_refusing_is_answered_with_one_line_and_no_query(): void
    {
        $this->actor();

        Task::creating(static function (): void {
            DB::statement('do $$ begin raise exception using errcode = \'40001\'; end $$');
        });

        JournalServer::tool(CreateTaskTool::class, ['title' => 'Fix the socket', 'brief' => ''])
            ->assertHasErrors([__('core.mcp.met_by_another')])
            ->assertDontSee('SQLSTATE');

        $this->assertDatabaseEmpty('tasks');
    }

    /**
     * An extension whose installed version declared one tool.
     */
    private function keptTool(): ExtensionVersionResource
    {
        $version = $this->keptVersion('box-labels', ExtensionFacts::from(['tools' => ['box_labels_create']]));

        Extension::query()->sole()->keepInstalled($version->facts);

        return $version;
    }

    /**
     * @return void
     */
    private function assertMissingBecause(string $line): void
    {
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'box_labels_create',
                'arguments' => [],
            ],
        ])->assertJsonPath('error.message', __($line, [
            'tool' => 'box_labels_create',
            'title' => 'Box Labels',
        ]));
    }
}
