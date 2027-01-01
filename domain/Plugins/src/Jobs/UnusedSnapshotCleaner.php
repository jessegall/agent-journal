<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Carbon\CarbonImmutable;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\SnapshotVolume;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Symfony\Component\Uid\Ulid;

/**
 * Removes the copies of projects that no check names any more: of a check that failed or is no longer kept, and of a
 * project that is gone.
 */
#[RunEvery(30)]
#[ReadsWholeTable('a clean-up every half hour of rows the clean-up of old rows keeps few', ['plugin_check_runs'])]
#[Queue('long'), Connection('long')]
final class UnusedSnapshotCleaner implements ShouldQueue
{
    use Queueable;

    /**
     * How many hours a copy stays before it counts as unused. A check names its copy only once it ended, which takes
     * less than one.
     */
    private const int KEPT_HOURS = 2;

    /**
     * Removes them; a journal without plugins has none.
     */
    public function handle(SnapshotVolume $volume): void
    {
        if (Plugin::query()->doesntExist()) {
            return;
        }

        $old = array_filter($volume->names(), self::isOld(...));

        $named = PluginCheckRun::queryUnder(Plugin::query())
            ->whereIn('snapshot_folder', $old)
            ->textsOf('snapshot_folder');

        $unused = array_values(array_diff($old, $named));

        if ($unused !== []) {
            $volume->remove($unused);
        }
    }

    /**
     * Whether the folder was made too long ago for a check that still goes on; its name holds the time.
     */
    private static function isOld(string $name): bool
    {
        $made = CarbonImmutable::instance(Ulid::fromString(strtoupper($name))->getDateTime());

        return $made->addHours(self::KEPT_HOURS)->isPast();
    }
}
