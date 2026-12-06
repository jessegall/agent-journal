<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final readonly class WaitDispatcher
{
    public function __construct(private RoutinePayload $payload, private RoutineHistory $history) {}

    public function describe(Await|Timer|Until|TimeoutAt|Timeout $request, int $version): WaitDefinition
    {
        return match (true) {
            $request instanceof Await => $this->forAwait($request, $version),
            $request instanceof Timer => $this->forTimer($request),
            $request instanceof Until => $this->forUntil($request),
            $request instanceof TimeoutAt => $this->forAwait($request->request, $version, $request->deadlineAt),
            $request instanceof Timeout => $this->forTimeout($request, $version),
        };
    }

    public function advance(RoutineRun $run, RoutineEntry $entry, WaitDefinition $wait): RoutineOutcome
    {
        if ($entry->outcome_tag === OutcomeTag::Returned) {
            return RoutineOutcome::returned(true);
        }

        if ($entry->outcome_tag === OutcomeTag::Thrown) {
            return RoutineOutcome::failed('timeout');
        }

        $due = $entry->deadline_at;
        $expired = $due !== null && $due->lessThanOrEqualTo(CarbonImmutable::now());

        if ($expired && $wait->await !== null) {
            $this->history->expire($run, $entry);

            return RoutineOutcome::failed('timeout');
        }

        if ($entry->wasRecentlyCreated || ! $this->isReady($wait, $expired)) {
            return RoutineOutcome::pending();
        }

        $result = $this->payload->freeze(['bool'], 1, true);
        $this->history->complete($run, $entry, $result, null);

        return RoutineOutcome::returned(true);
    }

    private function isReady(WaitDefinition $wait, bool $isDue): bool
    {
        if ($wait->await === null) {
            return $isDue;
        }

        return ($wait->await->ready)();
    }

    private function forAwait(Await $await, int $version, DateTimeImmutable|null $deadline = null): WaitDefinition
    {
        $subject = $this->payload->freezeInput($await->subject, $version);
        $type = new RoutineType('await', 1);
        $input = ['condition' => $await->condition, 'subject' => $subject, 'subject_version' => $version];

        if ($deadline !== null) {
            $input['deadline'] = self::utc($deadline);
        }

        $description = new RequestDescription($type, $input);

        return new WaitDefinition($description, $deadline, $await);
    }

    private function forTimeout(Timeout $timeout, int $version): WaitDefinition
    {
        if (! $timeout->request instanceof Await) {
            throw RoutinePayloadInvalid::forType('timed await');
        }

        $wait = $this->forAwait($timeout->request, $version);
        $type = new RoutineType('timed-await', 1);
        $input = [...$wait->request->input, 'seconds' => $timeout->seconds];
        $description = new RequestDescription($type, $input);
        $deadline = CarbonImmutable::now()->addSeconds($timeout->seconds);

        return new WaitDefinition($description, $deadline, $timeout->request);
    }

    private function forTimer(Timer $timer): WaitDefinition
    {
        $type = new RoutineType('timer', 1);
        $description = new RequestDescription($type, ['seconds' => $timer->seconds]);
        $deadline = CarbonImmutable::now()->addSeconds($timer->seconds);

        return new WaitDefinition($description, $deadline, null);
    }

    private function forUntil(Until $until): WaitDefinition
    {
        $type = new RoutineType('until', 1);
        $description = new RequestDescription($type, ['at' => self::utc($until->at)]);

        return new WaitDefinition($description, $until->at, null);
    }

    private static function utc(DateTimeImmutable $at): string
    {
        return CarbonImmutable::instance($at)->utc()->format('Y-m-d\TH:i:s.u\Z');
    }
}
