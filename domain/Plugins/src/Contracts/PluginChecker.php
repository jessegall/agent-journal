<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\MissingChecker;
use Illuminate\Container\Attributes\Bind;

/**
 * Runs a release's check on the exact copy of a checkout and reports what it found.
 */
#[Bind(MissingChecker::class)]
interface PluginChecker
{
    /**
     * The report of the release's check on the snapshot.
     */
    public function reportOn(PluginRelease $release, CheckoutSnapshot $snapshot): CheckReport;
}
