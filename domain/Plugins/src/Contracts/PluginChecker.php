<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use App\Engine\Options\Option;
use Closure;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\ProjectFolders;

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

    /**
     * The folders to check and to leave out in the snapshot; none when the plugin cannot look for them or found nothing.
     *
     * @param  CheckerDescription  $description
     * @param  CheckoutSnapshot  $snapshot
     * @return Option<ProjectFolders>
     */
    public function findFolders(CheckerDescription $description, CheckoutSnapshot $snapshot): Option;
}
