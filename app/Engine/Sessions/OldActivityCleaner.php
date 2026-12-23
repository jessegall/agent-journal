<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Models\Process;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Deletes what agents did longer ago than a user wants to keep: each step of their tools, the changes in files and the
 * commands with their output, and the steps beyond the newest ones a user keeps. The runs themselves stay, as do all
 * messages and records, and of a run that still goes on only what its states never read back goes.
 */
final readonly class OldActivityCleaner
{
    /**
     * The key of the setting that says how many days it is kept.
     */
    public const string KEPT_DAYS = 'engine.activity_kept_days';

    /**
     * The days it is kept unless a user says otherwise.
     */
    public const int KEPT_DAYS_DEFAULT = 30;

    /**
     * The key of the setting that says how many of the newest steps of ended runs are kept.
     */
    public const string KEPT_HOOK_CALLS = 'engine.hook_calls_kept';

    /**
     * The steps kept unless a user says otherwise.
     */
    public const int KEPT_HOOK_CALLS_DEFAULT = 1000;

    /**
     * Holds a call of a run outside the turn of the run's newest call.
     */
    private const string NOT_IN_CURRENT_TURN = 'driver_run_hook_calls.turn_id is distinct from'
        .' (select newest.turn_id from driver_run_hook_calls newest'
        .' where newest.driver_run_id = driver_run_hook_calls.driver_run_id'
        .' order by newest.number desc limit 1)';

    /**
     * How many rows go at once, so none of the tables is held for long.
     */
    private const int PART = 500;

    /**
     * The most runs cleaned in one time; the rest follows the next time.
     */
    private const int RUNS_LIMIT = 200;

    public function __construct(private Settings $settings, private HookReceiptLog $receipts) {}

    /**
     * Deletes the outdated rows of each table.
     */
    public function __invoke(): void
    {
        $days = max(1, $this->settings->numberOf(self::KEPT_DAYS));
        $oldest = CarbonImmutable::now()->subDays($days);

        $isOld = static fn (Builder $query): Builder => $query->where('created_at', '<', $oldest);

        $runs = DriverRun::query()
            ->where('is_ended', true)
            ->where(static fn (Builder $query): Builder => $query
                ->whereHas('hookCalls', $isOld)
                ->orWhereHas('fileChanges', $isOld))
            ->oldest('id')
            ->limit(self::RUNS_LIMIT)
            ->get();

        foreach ($runs as $run) {
            self::deleteParts(static fn (): Builder|Relation => $run->hookCalls()->where('created_at', '<', $oldest));
            self::deleteParts(static fn (): Builder|Relation => $run->fileChanges()->where('created_at', '<', $oldest));
        }

        self::deleteParts(static fn (): Builder => Process::query()
            ->where('created_at', '<', $oldest)
            ->whereIn('run_id', DriverRun::query()->where('is_ended', true)->select('id')));

        $this->deleteHookCallsBeyondKept();
        $this->receipts->deleteOld();
    }

    /**
     * Deletes the steps of ended runs older than the newest ones a user keeps, counted over all runs.
     */
    private function deleteHookCallsBeyondKept(): void
    {
        $kept = max(1, $this->settings->numberOf(self::KEPT_HOOK_CALLS));

        $firstGone = DriverRunHookCall::queryUnder(DriverRun::query())
            ->latest('id')
            ->offset($kept)
            ->limit(1)
            ->value('id');

        if ($firstGone === null) {
            return;
        }

        $ended = static fn (): Builder => DriverRun::query()->where('is_ended', true);
        $goingOn = static fn (): Builder => DriverRun::query()->where('is_ended', false);

        self::deleteParts(static fn (): Builder => DriverRunHookCall::queryUnder($ended())
            ->where('id', '<=', $firstGone));

        // A terminal's run goes on for its whole session; what its states read back stays: the turn it is in, the calls
        // that started or answered a subagent, and those the journal refused.
        self::deleteParts(static fn (): Builder => DriverRunHookCall::queryUnder($goingOn())
            ->where('id', '<=', $firstGone)
            ->whereNull('native_subagent_key')
            ->whereNull('dispatched_subagent_key')
            ->whereNull('refusal')
            ->whereRaw(self::NOT_IN_CURRENT_TURN));
    }

    /**
     * Deletes the rows of the query a part at a time.
     *
     * @param  Closure(): (Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>)  $outdated
     */
    private static function deleteParts(Closure $outdated): void
    {
        do {
            $ids = $outdated()->limit(self::PART)->pluck('id');

            $outdated()->whereKey($ids)->delete();
        } while ($ids->count() === self::PART);
    }
}
