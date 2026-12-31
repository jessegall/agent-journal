<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude;
use App\Drivers\Claude\StreamJsonEvent;
use App\Drivers\Codex;
use App\Drivers\Codex\AppServerMessage;
use App\Drivers\Codex\ExecEvent;
use App\Drivers\JsonLine;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Contracts\RelayDriver;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Every driver reports the limits and the tokens of its account, or says why its runs cannot.
 */
#[WalkerTest]
final class DriverUsageTest extends EngineTestCase
{
    /**
     * A Claude line with its limits and one with the tokens of a turn.
     */
    private const string CLAUDE_LIMITS = '{"type":"rate_limit_event","rate_limit_info":{"unifiedWindows":'
        .'{"seven_day":{"utilization":0.03,"resetsAt":4102444800}}}}';

    private const string CLAUDE_RESULT = '{"type":"result","usage":{"input_tokens":1,'
        .'"cache_creation_input_tokens":2,"cache_read_input_tokens":3,"output_tokens":4}}';

    /**
     * The line with the tokens of a `codex exec` turn.
     */
    private const string CODEX_TURN = '{"type":"turn.completed","usage":{"input_tokens":6,"output_tokens":4}}';

    public function test_each_driver_reports_its_limits_and_tokens_or_says_why_not(): void
    {
        $drivers = $this->app->make(DriverRegistry::class);
        $limits = $this->limitProofs();
        $tokens = $this->tokenProofs();

        foreach ($drivers->keys() as $key) {
            $reporting = $drivers->classOf($key)::usageReporting();

            foreach ([[$reporting->withoutLimits, $limits, 'limits'], [$reporting->withoutTokens, $tokens, 'tokens']] as $part) {
                [$why, $proofs, $name] = $part;

                if ($why->isDefined()) {
                    $this->assertNotSame('', trim($why->get()), "{$key} gives no reason for its {$name}.");

                    continue;
                }

                $this->assertArrayHasKey($key, $proofs, "{$key} says it reports {$name} and nothing proves it.");
                $this->assertGreaterThan(0, $proofs[$key](), "{$key} reports no {$name}.");
            }
        }
    }

    /**
     * How many limits each driver takes from what its runs send.
     *
     * @return array<string, callable(): int>
     */
    private function limitProofs(): array
    {
        $claude = fn (): int => count(StreamJsonEvent::of(JsonLine::fromText(self::CLAUDE_LIMITS))->usageLimits());
        $codex = fn (): int => count($this->codexRolloutFacts()['limits']);

        return [
            Claude\StreamJsonDriver::key() => $claude,
            Claude\RelayDriver::key() => fn (): int => count(
                $this->relay(Claude\RelayDriver::class)->turnUsage(self::CLAUDE_LIMITS)->limits,
            ),
            Claude\TerminalDriver::key() => fn (): int => count($this->claudeStatusLineLimits()),
            Codex\AppServerDriver::key() => fn (): int => count(AppServerMessage::of(JsonLine::fromText(json_encode([
                'method' => 'account/rateLimits/updated',
                'params' => ['rateLimits' => ['primary' => [
                    'usedPercent' => 3, 'windowDurationMins' => 300, 'resetsAt' => 4102444800,
                ]]],
            ])))->usageLimits()),
            Codex\ExecDriver::key() => $codex,
            Codex\RelayDriver::key() => $codex,
            Codex\TerminalDriver::key() => $codex,
        ];
    }

    /**
     * The tokens each driver takes from the end of a turn.
     *
     * @return array<string, callable(): int>
     */
    private function tokenProofs(): array
    {
        return [
            Claude\StreamJsonDriver::key() => fn (): int => StreamJsonEvent::of(
                JsonLine::fromText(self::CLAUDE_RESULT),
            )->usedTokens(),
            Claude\RelayDriver::key() => fn (): int => $this->relay(Claude\RelayDriver::class)
                ->turnUsage(self::CLAUDE_RESULT)->tokens->get(),
            Codex\AppServerDriver::key() => fn (): int => AppServerMessage::of(JsonLine::fromText(json_encode([
                'method' => 'thread/tokenUsage/updated',
                'params' => ['tokenUsage' => ['last' => ['totalTokens' => 10]]],
            ])))->lastTokens(),
            Codex\ExecDriver::key() => fn (): int => ExecEvent::fromText(self::CODEX_TURN)->usedTokens(),
            Codex\RelayDriver::key() => fn (): int => $this->relay(Codex\RelayDriver::class)
                ->turnUsage(self::CODEX_TURN)->tokens->get(),
        ];
    }

    /**
     * The driver of a run on the user's machine.
     *
     * @param  class-string<RelayDriver>  $class
     */
    private function relay(string $class): RelayDriver
    {
        return $this->app->make($class);
    }

    /**
     * What the reader of the Codex rollout finds for the hooks of a run.
     *
     * @return array{limits: list<array<string, int>>}
     */
    private function codexRolloutFacts(): array
    {
        $count = json_encode(['type' => 'event_msg', 'payload' => [
            'type' => 'token_count',
            'info' => ['last_token_usage' => ['total_tokens' => 10], 'model_context_window' => 100],
            'rate_limits' => ['primary' => ['window_minutes' => 300, 'used_percent' => 3, 'resets_at' => 4102444800]],
        ]]);
        $reader = base_path('app/Drivers/Codex/resources/context-usage.jq');
        $result = Process::input("[{$count}]")->run(['jq', '-f', $reader]);

        return json_decode($result->throw()->output(), true);
    }

    /**
     * The limits Claude's status line keeps for the hooks of a terminal.
     *
     * @return list<array<string, int>>
     */
    private function claudeStatusLineLimits(): array
    {
        $folder = sys_get_temp_dir().'/driver-usage-'.Str::random(8);
        $status = ['session_id' => 'one', 'rate_limits' => ['seven_day' => [
            'used_percentage' => 3, 'resets_at' => 4102444800,
        ]]];

        Process::env(['JOURNAL_CONTEXT_FOLDER' => $folder])
            ->input(json_encode($status))
            ->run(['sh', base_path('app/Drivers/Claude/resources/status-line.sh')])
            ->throw();

        $kept = File::json("{$folder}/one.json");

        File::deleteDirectory($folder);

        return $kept['limits'];
    }
}
