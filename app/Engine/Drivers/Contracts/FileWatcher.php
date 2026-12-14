<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\HookCall;

/**
 * How a driver's runs report the files they change: a driver names its watcher, and drivers may share one.
 */
interface FileWatcher
{
    /**
     * The file changes a hook call of the run reports; none for a call that reports none, and none at all from a
     * watcher whose runs report their changes on their own.
     *
     * @param  HookCall  $call
     * @return list<FileChangeData>
     */
    public function changesOf(HookCall $call): array;
}
