<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use App\Projects\Contracts\ProjectDestination;

/**
 * A write tool whose new row goes to the project the caller has selected.
 *
 * @property-read ProjectDestination $destination
 *
 * @deprecated
 */
trait CreatesInSelectedProject
{
    /**
     * The id of the project the caller has selected, where the new row goes.
     */
    private function selectedProject(): string
    {
        return $this->destination->selectedProject();
    }
}
