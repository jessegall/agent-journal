<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\MockServer;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[ScriptTest('app/Drivers/resources/journal-hook.sh')]
final class JournalHookScriptTest extends EngineTestCase
{
    /**
     * A journal that answers every hook with the reply the environment names.
     */
    private const string ROUTER = <<<'PHP'
        <?php

        header('Content-Type: application/json');

        echo getenv('REPLY');
        PHP;

    /**
     * The reason a refusal gives.
     */
    private const string REASON = 'Not allowed here.';

    /**
     * The context lines a reply gives.
     */
    private const string CONTEXT = 'Read the note.';

    public function test_a_refusal_without_output_prints_only_its_reason_and_exits_with_its_code(): void
    {
        $result = $this->relay([
            'stderr' => self::REASON,
            'exitCode' => 2,
        ], 'PreToolUse');

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame(self::REASON, $result->errorOutput());
    }

    public function test_context_without_errors_is_printed_and_exits_with_zero(): void
    {
        $result = $this->relay([
            'stdout' => self::CONTEXT,
            'exitCode' => 0,
        ], 'UserPromptSubmit');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame(self::CONTEXT, $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function test_a_reply_with_nothing_to_print_exits_with_zero_and_prints_nothing(): void
    {
        $result = $this->relay(['exitCode' => 0], 'PostToolUse');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function test_a_reply_whose_text_is_no_string_fails_the_hook(): void
    {
        $result = $this->relay([
            'stdout' => 5,
            'exitCode' => 0,
        ], 'UserPromptSubmit');

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('unreadable', $result->errorOutput());
    }

    /**
     * Runs the hook against a journal that answers with the reply.
     *
     * @param  array<string, mixed>  $reply
     * @param  string  $hookType
     * @return ProcessResult
     */
    private function relay(array $reply, string $hookType): ProcessResult
    {
        $folder = sys_get_temp_dir().'/journal-hook-'.Str::random(8);
        $router = "{$folder}/router.php";

        File::ensureDirectoryExists($folder);

        File::put($router, self::ROUTER);

        $journal = MockServer::start($router, ['REPLY' => json_encode($reply, JSON_THROW_ON_ERROR)]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'token',
        ])
            ->input('{}')
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), 'claude', $hookType]);

        $journal->stop();

        File::deleteDirectory($folder);

        return $result;
    }
}
