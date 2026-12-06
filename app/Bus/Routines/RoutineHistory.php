<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineHistoryMismatch;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\DatabaseManager;
use PhpOption\Option;

final readonly class RoutineHistory
{
    public function __construct(private DatabaseManager $databases) {}

    public function matchOrAppend(HistoryPosition $position, RequestDescription $request): RoutineEntry
    {
        return $this->databases->connection()->transaction(fn () => $this->match($position, $request));
    }

    /** @param array<string, mixed> $answer */
    public function complete(
        RoutineRun $run,
        RoutineEntry $entry,
        array $answer,
        ?RequestDescription $inverse,
    ): void {
        $this->databases->connection()->transaction(function () use ($run, $entry, $answer, $inverse): void {
            $sequence = $run->takeSequence();
            $entry->complete($answer, $sequence, $inverse);
        });
    }

    /** @param array<string, mixed> $answer */
    public function finish(RoutineRun $run, HistoryPosition $position, array $answer): void
    {
        $this->databases->connection()->transaction(function () use ($run, $position, $answer): void {
            $this->checkTail($position);
            $run->complete($answer);
        });
    }

    public function fail(RoutineRun $run, HistoryPosition $position): void
    {
        $this->databases->connection()->transaction(function () use ($run, $position): void {
            $this->checkTail($position);
            $run->fail('routine_failed');
        });
    }

    public function block(RoutineRun $run, RoutineHistoryMismatch $failure): void
    {
        $run->block($failure->fields());
    }

    private function match(HistoryPosition $position, RequestDescription $request): RoutineEntry
    {
        $found = $this->read($position);

        if ($found->isEmpty()) {
            return RoutineEntry::intend($position, $request);
        }

        $entry = $found->get();
        $expected = $entry->request();

        if ($entry->position !== $position->position || $expected->fields() !== $request->fields()) {
            throw RoutineHistoryMismatch::at($position, $expected, $request);
        }

        return $entry;
    }

    private function checkTail(HistoryPosition $position): void
    {
        $tail = $this->read($position);

        if ($tail->isDefined()) {
            throw RoutineHistoryMismatch::at($position, $tail->get()->request(), null);
        }
    }

    /** @return Option<RoutineEntry> */
    private function read(HistoryPosition $position): Option
    {
        $context = ResolverContext::of(['position' => $position]);
        $entry = ResolverFactory::build(ReadRoutineEntry::class, $context);

        return $entry->read();
    }
}
