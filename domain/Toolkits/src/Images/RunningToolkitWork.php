<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Domains\Contracts\RunningWorkSource;
use Domain\Toolkits\Models\ToolkitBuild;
use Override;

/**
 * The images being built or checked now, which an update of the journal waits for.
 */
final readonly class RunningToolkitWork implements RunningWorkSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningWork(): array
    {
        $lines = [];

        foreach (ToolkitBuild::query()->inWork()->get() as $build) {
            $lines[] = __('toolkits.running_work', ['toolkits' => $build->manifest->chosenLine()]);
        }

        return $lines;
    }
}
