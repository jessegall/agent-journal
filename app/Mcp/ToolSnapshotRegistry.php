<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Data\ToolSnapshotData;
use Closure;

/**
 * Holds each snapshot of the tools a worker built, as building every tool takes longer than most calls. It is the same in every
 * request of the worker and holds nothing of a user: the tools change only with an update, which starts new workers.
 */
final class ToolSnapshotRegistry
{
    /**
     * The snapshots, by the classes of their tools.
     *
     * @var array<string, ToolSnapshotData>
     */
    private array $snapshots = [];

    /**
     * The snapshot of the tools, built the first time only.
     *
     * @param  list<class-string>  $classes
     * @param  Closure(list<class-string>): ToolSnapshotData  $build
     * @return ToolSnapshotData
     */
    public function snapshotOf(array $classes, Closure $build): ToolSnapshotData
    {
        return $this->snapshots[implode('|', $classes)] ??= $build($classes);
    }
}
