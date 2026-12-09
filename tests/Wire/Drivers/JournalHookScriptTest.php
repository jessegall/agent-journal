<?php

declare(strict_types=1);

namespace Tests\Wire\Drivers;

use App\Drivers\Hooks\Data\HookResponse;
use App\Drivers\Hooks\Enums\HookEvent;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\TestCase;

/**
 * The hook relay every agent image runs: it sends the hook to the journal's address from its origin file with the
 * bearer on curl's standard input, plays the journal's reply back exactly, and fails a hook it cannot relay with the
 * moment's own failure code.
 */
#[OverTheWire]
final class JournalHookScriptTest extends TestCase
{
    private const string SCRIPT = 'app/Drivers/resources/journal-hook.sh';

    private const string ORIGIN = 'http://journal:54700';

    private const string TOKEN = 'hook-token-0123456789';

    private const string KEPT_TOKEN = 'kept-turn-token-9876543210';

    private const string PAYLOAD = '{"hook_event_name":"Stop"}';

    private const string TRANSCRIPT = 'tests/Fixtures/Drivers/claude-code-transcript.jsonl';

    private const string USAGE_READER = 'app/Drivers/Claude/resources/context-usage.jq';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-hook-relay-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
        File::put("{$this->folder}/origin", self::ORIGIN."\n");
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    public function test_each_reply_is_played_back_exactly(): void
    {
        foreach ([0, 1, 2] as $code) {
            $response = new HookResponse("out{$code}\n", "err{$code}", $code);
            $this->reply($response, 200);

            $relay = $this->relay(HookEvent::Stop);

            $played = [$relay->getExitCode(), $relay->getOutput(), $relay->getErrorOutput()];
            $this->assertSame([$response->exitCode, $response->stdout, $response->stderr], $played);
        }
    }

    public function test_the_hook_goes_to_the_origin_file_with_the_bearer_only_on_curls_input(): void
    {
        $this->reply(new HookResponse('', '', 0), 200);

        $this->relay(HookEvent::PreToolUse, ['JOURNAL_URL' => 'https://elsewhere.example']);

        $arguments = $this->argumentsOfCall(0);
        $this->assertSame(['-q', '--config', '-'], array_slice($arguments, 0, 3));
        $this->assertSame(self::ORIGIN.'/hooks/claude-code', end($arguments));
        $this->assertSame('0', $this->optionOf($arguments, '--max-redirs'));
        $this->assertNotContains('--location', $arguments);
        $this->assertStringNotContainsString(self::TOKEN, File::get("{$this->folder}/requests.log"));
        $this->assertStringContainsString(self::TOKEN, File::get("{$this->folder}/hook-config"));
        $this->assertSame(self::PAYLOAD, File::get("{$this->folder}/hook-payload"));
    }

    public function test_a_kept_provider_s_hook_carries_the_token_of_the_turn_it_runs_now(): void
    {
        $this->reply(new HookResponse('', '', 0), 200);
        File::put("{$this->folder}/token", self::KEPT_TOKEN);

        $this->relay(HookEvent::Stop, ['JOURNAL_TOKEN_FILE' => "{$this->folder}/token"]);

        $config = File::get("{$this->folder}/hook-config");
        $this->assertStringContainsString(self::KEPT_TOKEN, $config);
        $this->assertStringNotContainsString(self::TOKEN, $config);
    }

    public function test_a_tool_waits_a_minute_and_every_other_moment_under_the_drivers_limit(): void
    {
        $this->reply(new HookResponse('', '', 0), 200);

        $this->relay(HookEvent::PreToolUse);
        $this->relay(HookEvent::Stop);

        $limits = [$this->optionOf($this->argumentsOfCall(0), '--max-time'), $this->optionOf($this->argumentsOfCall(1), '--max-time')];
        $this->assertSame(['60', '590'], $limits);
    }

    public function test_a_hook_that_cannot_be_relayed_fails_with_its_moments_code(): void
    {
        $failures = [
            'two replies' => fn () => $this->replyTwice(),
            'refused' => fn () => $this->reply(new HookResponse('', '', 0), 401),
            'redirected' => fn () => $this->reply(new HookResponse('', '', 0), 302),
            'an unknown code' => fn () => $this->reply(new HookResponse('', '', 7), 200),
            'a stall' => fn () => File::put("{$this->folder}/hook-curl-exit", '28'),
            'unreachable' => fn () => File::put("{$this->folder}/hook-curl-exit", '7'),
        ];

        foreach ($failures as $failure) {
            $failure();

            $tool = $this->relay(HookEvent::PreToolUse);
            $stop = $this->relay(HookEvent::Stop);

            $this->assertSame([2, 1], [$tool->getExitCode(), $stop->getExitCode()]);
            $this->assertSame('', $tool->getOutput());
            $this->assertMatchesRegularExpression('/^journal-hook:\s.+\.\n$/', $tool->getErrorOutput());
            File::delete("{$this->folder}/hook-curl-exit");
        }
    }

    public function test_the_tokens_the_context_holds_come_along_read_from_the_transcripts_last_lines(): void
    {
        $this->reply(new HookResponse('', '', 0), 200);
        $transcript = "{$this->folder}/transcript.jsonl";
        File::copy(base_path(self::TRANSCRIPT), $transcript);
        $payload = json_encode(['hook_event_name' => 'PostToolUse', 'transcript_path' => $transcript]);
        $reader = ['JOURNAL_CONTEXT_USAGE_READER' => base_path(self::USAGE_READER)];

        $this->relay(HookEvent::PostToolUse, $reader, (string) $payload);

        $sent = json_decode(File::get("{$this->folder}/hook-payload"), true);
        $this->assertSame($this->tokensOfLastAssistantRecordIn($transcript), $sent['journal_context_tokens']);
        $this->assertSame($transcript, $sent['transcript_path']);
    }

    public function test_without_jq_or_an_origin_nothing_is_sent(): void
    {
        $this->reply(new HookResponse('', '', 0), 200);

        $withoutJq = $this->relay(HookEvent::Stop, ['PATH' => $this->toolsWithoutJq()]);
        $withoutOrigin = $this->relay(HookEvent::Stop, ['JOURNAL_ORIGIN_FILE' => "{$this->folder}/missing"]);

        $this->assertSame([1, 1], [$withoutJq->getExitCode(), $withoutOrigin->getExitCode()]);
        $this->assertFileDoesNotExist("{$this->folder}/requests.log");
    }

    /**
     * The tokens the transcript's last assistant record held: its input, cache-read and cache-written tokens.
     */
    private function tokensOfLastAssistantRecordIn(string $transcript): int
    {
        $records = array_map($this->recordOf(...), File::lines($transcript)->filter()->all());
        $assistantRecords = array_filter($records, $this->isAssistantRecord(...));
        $usage = end($assistantRecords)['message']['usage'];

        return $usage['input_tokens'] + $usage['cache_creation_input_tokens'] + $usage['cache_read_input_tokens'];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function recordOf(string $line): array|null
    {
        return json_decode($line, true);
    }

    /**
     * @param  array<string, mixed>|null  $record
     */
    private function isAssistantRecord(array|null $record): bool
    {
        return ($record['type'] ?? null) === 'assistant' && isset($record['message']['usage']);
    }

    private function reply(HookResponse $response, int $status): void
    {
        File::put("{$this->folder}/hook-reply", $response->toJson());
        File::put("{$this->folder}/hook-status", (string) $status);
    }

    private function replyTwice(): void
    {
        $response = new HookResponse('', '', 0);
        $this->reply($response, 200);
        File::append("{$this->folder}/hook-reply", $response->toJson());
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function relay(HookEvent $moment, array $environment = [], string $payload = self::PAYLOAD): Process
    {
        $docker = new MockDocker($this->folder);
        $variables = [
            ...$docker->environment(),
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'JOURNAL_TOKEN' => self::TOKEN,
            ...$environment,
        ];
        $command = ['/bin/sh', base_path(self::SCRIPT), 'claude-code', $moment->value];
        $relay = new Process($command, $this->folder, $variables, $payload, 10);
        $relay->run();

        return $relay;
    }

    /**
     * A PATH with the tools the relay runs before it sends, but no jq.
     */
    private function toolsWithoutJq(): string
    {
        $tools = "{$this->folder}/tools";
        File::makeDirectory($tools);

        foreach (['cat', 'head', 'mktemp', 'rm'] as $tool) {
            $found = (string) exec("command -v {$tool}");
            symlink($found, "{$tools}/{$tool}");
        }

        return $tools;
    }

    /**
     * The words curl was called with, the call's number counted from 0.
     *
     * @return list<string>
     */
    private function argumentsOfCall(int $call): array
    {
        $calls = File::lines("{$this->folder}/requests.log")->filter()->values()->all();

        return explode(' ', $calls[$call]);
    }

    /**
     * @param  list<string>  $arguments
     */
    private function optionOf(array $arguments, string $option): string
    {
        $location = array_search($option, $arguments, true);

        return $arguments[$location + 1];
    }
}
