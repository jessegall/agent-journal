<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\RunningWorkSource;
use Domain\Integrations\Models\RepositoryImport;
use Override;

/**
 * The repositories being cloned now, which switching the domain off or an update waits for.
 */
final readonly class RunningCloneWork implements RunningWorkSource
{
    #[Override]
    public function runningWork(): array
    {
        $lines = [];

        foreach (RepositoryImport::query()->waiting()->get() as $import) {
            $lines[] = __('integrations.running_work', ['repository' => $import->repository]);
        }

        return $lines;
    }
}
