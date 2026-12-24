<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Closure;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;

/**
 * A checker the journal can run for a plugin that names it: it reads the exact copy of a checkout and reports what it
 * found.
 */
interface PluginChecker
{
    /**
     * The key a plugin names it by in its description.
     */
    public function key(): string;

    /**
     * The report on the files of the snapshot, by the description the plugin gives of the checker. The closure is given
     * how many files were checked so far and how many there are, and says whether the check goes on.
     *
     * @param  string  $projectId  the project the copy is of
     * @param  CheckerDescription  $description
     * @param  CheckoutSnapshot  $snapshot
     * @param  FilesToCheck  $files
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    public function reportOn(
        string $projectId,
        CheckerDescription $description,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        Closure $advance,
    ): CheckReport;
}
