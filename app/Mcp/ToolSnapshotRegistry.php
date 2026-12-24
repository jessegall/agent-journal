<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Data\ToolSnapshotData;
use Closure;

/**
 * Holds each snapshot of the tools a worker built, as building every tool takes longer than most calls. The classes change
 * only with an update, which starts new workers, and the added tools with what a project has switched on.
 */
final class ToolSnapshotRegistry
{
    /**
     * The snapshots, by the classes of their tools and what was added.
     *
     * @var array<string, ToolSnapshotData>
     */
    private array $snapshots = [];

    /**
     * The snapshot of the tools, built the first time only.
     *
     * @param  list<class-string>  $classes
     * @param  list<array<string, mixed>>  $added  the tools without a class, as an agent reads them
     * @param  Closure(list<class-string>, list<array<string, mixed>>): ToolSnapshotData  $build
     * @return ToolSnapshotData
     */
    public function snapshotOf(array $classes, array $added, Closure $build): ToolSnapshotData
    {
        $key = hash('sha256', json_encode([$classes, $added], JSON_THROW_ON_ERROR));

        return $this->snapshots[$key] ??= $build($classes, $added);
    }
}
