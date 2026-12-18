<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models\Support;

use App\Engine\States\Enums\HookType;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits driver runs by their newest hook calls, read one per run through the index on the run and the number.
 */
final readonly class OpenTurnCondition
{
    /**
     * Keeps the runs whose newest prompt or stop is a prompt or a refused stop; of a run with neither, whose newest hook
     * call is one of the turn events or a refused stop.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $runs
     * @param  list<HookType>  $turnEvents
     * @return void
     */
    public static function limit(Builder $runs, array $turnEvents): void
    {
        $events = array_map(static fn (HookType $type): string => $type->value, $turnEvents);
        $marks = array_fill(0, count($events), '?');
        $placeholders = implode(', ', $marks);

        $newestBoundOpensTurn = 'select h.event = ? or h.refusal is not null from driver_run_hook_calls h'
            .' where h.driver_run_id = driver_runs.id and h.event in (?, ?) order by h.number desc limit 1';

        $lastCallKeepsTurnOpen = "select h.event in ({$placeholders}) or (h.event = ? and h.refusal is not null)"
            .' from driver_run_hook_calls h where h.driver_run_id = driver_runs.id order by h.number desc limit 1';

        $runs->whereRaw("coalesce(({$newestBoundOpensTurn}), ({$lastCallKeepsTurnOpen}), false) = true", [
            HookType::PromptSubmitted->value,
            HookType::PromptSubmitted->value,
            HookType::StopRequested->value,
            ...$events,
            HookType::StopRequested->value,
        ]);
    }
}
