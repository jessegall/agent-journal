<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Options\Option;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

#[ScriptTest('app/Drivers/resources/journal-hook.sh')]
final class JournalHookScriptTest extends EngineTestCase
{
    /**
     * A journal that answers every hook with the reply the environment names.
     */
    private const string ROUTER = <<<'PHP'
        <?php

        header('Content-Type: application/json');

        if (getenv('RECEIVED') !== false) {
            file_put_contents(getenv('RECEIVED'), file_get_contents('php://input'));
        }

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

    public function test_the_lines_an_agent_shows_are_passed_on_and_print_nothing(): void
    {
        $received = sys_get_temp_dir().'/journal-shown-'.Str::random(8).'.json';

        $payload = json_encode([
            'message_id' => 'text-1',
            'index' => 2,
            'final' => false,
            'delta' => "Reading it.\n",
        ], JSON_THROW_ON_ERROR);

        $result = $this->relay([], 'MessageDisplay', $payload, $received);

        $this->assertSame([0, ''], [$result->exitCode(), $result->output().$result->errorOutput()]);

        $this->assertSame([
            'textId' => 'text-1',
            'index' => 2,
            'words' => "Reading it.\n",
        ], File::json($received));

        File::delete($received);
    }

    public function test_only_the_last_lines_of_a_transcript_are_read(): void
    {
        $response = static fn (int $tokens): string => json_encode([
            'type' => 'assistant',
            'message' => ['usage' => ['input_tokens' => $tokens]],
        ], JSON_THROW_ON_ERROR);

        $short = str_repeat("{\"type\":\"user\"}\n", 98);

        $long = json_encode([
            'type' => 'user',
            'text' => str_repeat('a', 300_000),
        ], JSON_THROW_ON_ERROR)."\n";

        $this->assertSame(700, $this->tokensIn($response(700)."\n".$short)->getOrElse(0));
        $this->assertTrue($this->tokensIn($response(700)."\n".$short."{}\n{}\n")->isEmpty());
        $this->assertTrue($this->tokensIn($response(700)."\n".$long)->isEmpty());
        $this->assertSame(900, $this->tokensIn($response(700)."\n".$long.$response(900)."\n")->getOrElse(0));
    }

    /**
     * The tokens the hook reports for the transcript; none when it found none.
     *
     * @param  string  $transcript
     * @return Option<int>
     */
    private function tokensIn(string $transcript): Option
    {
        $folder = sys_get_temp_dir().'/journal-transcript-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/transcript.jsonl", $transcript);

        $this->relay(
            ['exitCode' => 0],
            'Stop',
            json_encode(['transcript_path' => "{$folder}/transcript.jsonl"], JSON_THROW_ON_ERROR),
            "{$folder}/received.json",
        );

        $received = File::json("{$folder}/received.json");

        File::deleteDirectory($folder);

        return Option::fromArraysValue($received, 'journal_context_tokens');
    }

    /**
     * Runs the hook against a journal that answers with the reply.
     *
     * @param  array<string, mixed>  $reply
     * @param  string  $hookType
     * @param  string  $payload  the hook's JSON
     * @param  string|null  $received  the file the journal writes what it was sent to
     * @return ProcessResult
     */
    private function relay(array $reply, string $hookType, string $payload = '{}', string|null $received = null): ProcessResult
    {
        $folder = sys_get_temp_dir().'/journal-hook-'.Str::random(8);
        $router = "{$folder}/router.php";

        File::ensureDirectoryExists($folder);

        File::put($router, self::ROUTER);

        $environment = array_filter([
            'REPLY' => json_encode($reply, JSON_THROW_ON_ERROR),
            'RECEIVED' => $received,
        ]);

        $journal = MockServer::start($router, $environment);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_CONTEXT_USAGE_READER' => base_path('app/Drivers/Claude/resources/context-usage.jq'),
        ])
            ->input($payload)
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), 'claude', $hookType]);

        $journal->stop();

        File::deleteDirectory($folder);

        return $result;
    }
}
