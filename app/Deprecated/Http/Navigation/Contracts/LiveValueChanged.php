<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
/** A committed change makes one named live value stale. 
 * @deprecated
 */
interface LiveValueChanged extends ClientUpdate
{
    /** The live event that notifies the browser of the change. */
    public function eventName(): string;

    /**
     * The props this change hands the page by value, by prop name, so the page writes them without reading them
     * again; none when the page reads them again.
     *
     * @return array<string, mixed>
     */
    public function deliveredProps(): array;
}
