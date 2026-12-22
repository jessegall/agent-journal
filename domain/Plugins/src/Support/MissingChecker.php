<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Models\PluginRelease;
use Override;

/**
 * The checker while the journal ships none: every run is incomplete, never passed.
 */
final readonly class MissingChecker implements PluginChecker
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportOn(PluginRelease $release, CheckoutSnapshot $snapshot): CheckReport
    {
        return CheckReport::incomplete('checker-missing');
    }
}
