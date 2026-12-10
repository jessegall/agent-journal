<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Data\OverviewSection;

/**
 * An owner's section of the calling agent's overview, read through the owner's own readers for the caller only.
 *
 * @deprecated
 */
interface OverviewContribution
{
    /**
     * The key of the section in the overview, such as tasks.
     */
    public function section(): string;

    /**
     * The section this contribution adds to the journal overview.
     */
    public function read(): OverviewSection;
}
