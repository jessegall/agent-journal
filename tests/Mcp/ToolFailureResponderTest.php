<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Authorization\Exceptions\PolicyRefused;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use App\Mcp\Dto\KeptCall;
use App\Mcp\JournalServer;
use App\Mcp\KeptCallCache;
use App\Mcp\ToolFailureResponder;
use App\Mcp\Tools\ConfirmTool;
use Closure;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Validation\ValidationException;
use Override;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(ToolFailureResponder::class)]
final class ToolFailureResponderTest extends EngineTestCase
{
    /**
     * Each tool with what it takes and the query that fails: a plain tool, a list tool and a command tool.
     */
    private const array TOOLS = [
        'a plain tool' => [IndexIntegrationsTool::class, [], 'from "integration_accounts"'],
        'a list tool' => [IndexTasksTool::class, [], 'from "tasks"'],
        'a command tool' => [
            CreateTaskTool::class,
            [
                'title' => 'Fix the socket',
                'brief' => '',
            ],
            'insert into "tasks"',
        ],
    ];

    private string $failingWords = '';

    /**
     * @var Closure(): Throwable
     */
    private Closure $failure;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        DB::beforeExecuting($this->failWhenAsked(...));
    }

    #[DataProvider('tools')]
    public function test_each_kind_of_refusal_reaches_the_agent_in_its_words(
        string $tool,
        array $arguments,
        string $query,
    ): void {
        $this->actor();

        foreach ($this->refusals() as [$failure, $words]) {
            $this->failOn($query, $failure);

            JournalServer::tool($tool, $arguments)->assertHasErrors([$words]);
        }
    }

    #[DataProvider('tools')]
    public function test_an_unknown_failure_is_one_line_and_its_trace_goes_in_the_system_log(
        string $tool,
        array $arguments,
        string $query,
    ): void {
        $this->actor();

        Exceptions::fake();

        $this->failOn($query, static fn (): Throwable => new RuntimeException('The drawer is stuck.'));

        JournalServer::tool($tool, $arguments)
            ->assertHasErrors([__('core.mcp.failed')])
            ->assertDontSee(['The drawer is stuck.', '.php']);

        Exceptions::assertReported(RuntimeException::class);
    }

    #[DataProvider('tools')]
    public function test_a_call_that_journal_confirm_goes_on_with_is_answered_the_same(
        string $tool,
        array $arguments,
        string $query,
    ): void {
        $this->actor();

        Exceptions::fake();

        $name = $this->app->make($tool)->name();

        $failures = [
            ...$this->refusals(),
            [static fn (): Throwable => new RuntimeException('The drawer is stuck.'), __('core.mcp.failed')],
        ];

        foreach ($failures as [$failure, $words]) {
            $id = $this->app->make(KeptCallCache::class)->keep(new KeptCall($name, $arguments));

            $this->failOn($query, $failure);

            JournalServer::tool(ConfirmTool::class, [
                'id' => $id,
                'answer' => 'Go on with it, please.',
            ])
                ->assertHasErrors([$words])
                ->assertDontSee('The drawer is stuck.');
        }
    }

    /**
     * @return array<string, array{class-string, array<string, mixed>, string}>
     */
    public static function tools(): array
    {
        return self::TOOLS;
    }

    /**
     * Each kind of refusal with the words the agent gets.
     *
     * @return list<array{Closure(): Throwable, string}>
     */
    private function refusals(): array
    {
        return [
            [static fn (): Throwable => RecordMissing::of(Task::class), RecordMissing::of(Task::class)->getMessage()],
            [static fn (): Throwable => PolicyRefused::because('The shelf is closed.'), 'The shelf is closed.'],
            [
                static fn (): Throwable => ValidationException::withMessages(['title' => 'The title is wrong.']),
                'The title is wrong.',
            ],
            [
                static fn (): Throwable => RecordReferenceMalformed::for('xx'),
                __('core.mcp.malformed_record', ['text' => 'xx']),
            ],
            [static fn (): Throwable => self::metByAnother(), __('core.mcp.met_by_another')],
        ];
    }

    /**
     * A failure the database gives when others changed the same record at once.
     */
    private static function metByAnother(): PDOException
    {
        return new class extends PDOException
        {
            public function __construct()
            {
                parent::__construct('could not serialize access');

                $this->code = '40001';
            }
        };
    }

    /**
     * Has each query that holds the words throw the failure, until others are given.
     *
     * @param  string  $words
     * @param  Closure(): Throwable  $failure
     */
    private function failOn(string $words, Closure $failure): void
    {
        $this->failingWords = $words;
        $this->failure = $failure;
    }

    /**
     * Throws the failure given last when the query holds its words.
     */
    private function failWhenAsked(string $query): void
    {
        if ($this->failingWords !== '' && str_contains($query, $this->failingWords)) {
            throw ($this->failure)();
        }
    }
}
