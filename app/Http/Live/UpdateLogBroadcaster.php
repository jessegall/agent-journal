<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Actors\JournalOwners;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Http\Support\UpdateLogLines;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the owners the lines the log of the running update gained.
 */
final readonly class UpdateLogBroadcaster
{
    /**
     * The most bytes of lines one broadcast carries.
     */
    private const int BYTES_LIMIT = 6_000;

    public function __construct(
        private UpdateFolder $folder,
        private JournalOwners $owners,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the newest lines past the ones already sent; the first of them are left out when all do not fit.
     */
    public function send(int $sent): void
    {
        $lines = $this->folder->lastLog()->map(UpdateLogLines::of(...))->getOrElse([]);
        $fitting = [];
        $bytes = 0;

        foreach (array_reverse(array_slice($lines, $sent)) as $line) {
            $cut = mb_strcut($line, 0, self::BYTES_LIMIT);
            $bytes += strlen($cut);

            if ($bytes > self::BYTES_LIMIT) {
                break;
            }

            $fitting[] = $cut;
        }

        if ($fitting === []) {
            return;
        }

        $after = count($lines) - count($fitting);

        $this->events->dispatch(new UpdateLogShown($this->owners->ids(), $after, array_reverse($fitting)));
    }
}
