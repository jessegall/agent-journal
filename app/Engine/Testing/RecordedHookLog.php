<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * The hook calls of a recorded run: each is shown once the recorded terminal has painted the screen it followed, as
 * the real run's hook calls arrived while its program painted.
 */
final class RecordedHookLog implements HookLog
{
    /**
     * The run every recorded hook call is played back under.
     */
    private const string RUN_ID = 'fake-run';

    /**
     * @var list<DriverRunHookCallResource>
     */
    private array $released = [];

    /**
     * Why each stop is refused, by its place among the recorded stops, the first as 1.
     *
     * @var array<int, string>
     */
    private array $stopRefusals = [];

    private int $stops = 0;

    /**
     * Shows recorded hook calls, each a JSON line of its number, event and payload.
     *
     * @param  list<string>  $lines
     */
    #[DecodesAnyJson]
    public function release(array $lines): void
    {
        foreach ($lines as $line) {
            $call = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $id = "fake-{$call['number']}";
            $refusal = $this->refusalOf($call['event']);

            $this->released[] = DriverRunHookCallResource::from([
                'id' => $id,
                'driver_run_id' => self::RUN_ID,
                'number' => $call['number'],
                'event' => $call['event'],
                'payload' => $call['payload'],
                'created_at' => now(),
                'updated_at' => now(),
                'tool_type' => ToolType::Other,
                'refusal' => $refusal,
            ]);
        }
    }

    /**
     * Shows the recorded stop of that number, the first as 1, as one the journal refused.
     */
    public function refuseStop(int $number, string $reason): void
    {
        $this->stopRefusals[$number] = $reason;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callsAfter(string $token, int $number): array
    {
        $after = [];

        foreach ($this->released as $call) {
            $isAfter = $call->number > $number;

            if ($isAfter) {
                $after[] = $call;
            }
        }

        return $after;
    }

    /**
     * Why the next recorded call of the event is refused; none for any but a stop that was named.
     *
     * @param  string  $event
     * @return Option<string>
     */
    private function refusalOf(string $event): Option
    {
        if ($event !== HookType::StopRequested->value) {
            return None::create();
        }

        $this->stops++;

        return Option::fromValue($this->stopRefusals[$this->stops] ?? null);
    }
}
