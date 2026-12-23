<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Closure;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Illuminate\Container\Attributes\Bind;

/**
 * Runs a release's check on the exact copy of a checkout and reports what it found.
 */
#[Bind(CodeCommandmentsChecker::class)]
interface PluginChecker
{
    /**
     * The report of the release's check on the snapshot; an empty key stands for every check of the release. The closure
     * is given how many files were checked so far and how many there are, and says whether the check goes on.
     *
     * @param  PluginRelease  $release
     * @param  string  $checkKey
     * @param  CheckoutSnapshot  $snapshot
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    public function reportOn(
        PluginRelease $release,
        string $checkKey,
        CheckoutSnapshot $snapshot,
        Closure $advance,
    ): CheckReport;
}
