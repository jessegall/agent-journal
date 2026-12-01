<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Accounts\Enums\UsageWindowSlot;
use App\Agents\Drivers\ClaudeCode\TurnResult;
use App\Agents\Drivers\Enums\DriverFailure;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Support\Recordings\CutExchange;
use App\Support\Recordings\Enums\Wire;
use App\Support\Recordings\Recordings;
use App\Values\UsageCost;
use App\Values\UsageWindowReading;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * A recorded headless turn, read chunk by chunk as the host sends it, gives its model, its limit window, its one
 * result's exact cost and a successful end; a turn that exits non-zero, or prints no result, does not.
 */
#[Group('end-to-end')]
final class ClaudeResultTest extends TestCase
{
    /**
     * How much of its week the recording account had used when the turns were recorded.
     */
    private const float WEEK_USED_PERCENT = 81.0;

    /**
     * What a real turn printed once its account's sign-in had expired: the answer the driver made up and its result.
     */
    private const string SIGN_IN_REFUSED = 'tests/Fixtures/Drivers/claude-code-sign-in-refused.jsonl';

    public function test_each_recorded_turn_gives_its_model_window_cost_and_success(): void
    {
        $recorded = [
            'headless-turn' => ['0.000877780000', '0.000313590000'],
            'one-shot-allowlist' => ['0.000831440000', '0.000729200000'],
        ];

        foreach ($recorded as $name => $costs) {
            $turns = $this->turnsOf($name);
            $this->assertCount(count($costs), $turns, $name);

            foreach ($turns as $index => $turn) {
                $this->assertRecordedTurn($turn, $costs[$index]);
            }
        }
    }

    public function test_a_turn_that_exits_non_zero_or_prints_no_result_does_not_succeed(): void
    {
        $result = new TurnResult('process-2');
        $result->read("{\"type\":\"system\",\"subtype\":\"init\",\"model\":\"m\"}\n{\"type\":\"res", CarbonImmutable::now());

        $this->assertSame(
            [false, 3, false],
            [
                $result->end(3)->isResultRead,
                $result->end(3)->exitCode,
                $result->end(3)->progress() === RequestProgress::Applied,
            ],
        );
    }

    public function test_a_turn_whose_sign_in_was_refused_names_it_and_ends_so(): void
    {
        $result = new TurnResult('process-3');
        $result->read((string) file_get_contents(base_path(self::SIGN_IN_REFUSED)), CarbonImmutable::now());

        $end = $result->end(1);

        $this->assertSame([DriverFailure::AuthenticationFailed, RequestOutcome::SignInRefused], [$end->failure, $end->outcome()]);
    }

    /**
     * @return list<CutExchange>
     */
    private function turnsOf(string $name): array
    {
        $recording = $this->journal->service(Recordings::class)->scenario('claude-code', $name);
        $exchanges = array_map($recording->exchange(...), $recording->exchangesOn(Wire::Driver));

        return array_values(array_filter(
            $exchanges,
            fn (CutExchange $exchange) => in_array('--print', $exchange->opening->argv, true),
        ));
    }

    private function assertRecordedTurn(CutExchange $turn, string $cost): void
    {
        $result = new TurnResult('process-1');
        $usage = [];
        $now = CarbonImmutable::parse('2026-11-28 06:00:00');

        foreach ($turn->events as $event) {
            if ($event->stream === 'stdout') {
                $usage = [...$usage, ...$result->read($event->bytes, $now)];
            }
        }

        $end = $result->end($turn->exitCode);
        $costs = array_values(array_filter($usage, fn ($reading) => $reading instanceof UsageCost));
        $windows = array_values(array_filter($usage, fn ($reading) => $reading instanceof UsageWindowReading));

        $this->assertSame(
            [[$cost], [UsageWindowSlot::SevenDay], [self::WEEK_USED_PERCENT], 'claude-haiku-5-5', RequestProgress::Applied],
            [
                array_map(fn (UsageCost $reading) => $reading->usd->amount, $costs),
                array_map(fn (UsageWindowReading $reading) => $reading->slot, $windows),
                array_map(fn (UsageWindowReading $reading) => round((float) $reading->usedPercent, 6), $windows),
                $end->model,
                $end->progress(),
            ],
        );
    }
}
