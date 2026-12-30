<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Contracts;

use App\Http\Spotlight\Data\SpotlightItemData;

/**
 * Lines a domain adds to the Spotlight, such as New task, for the user who opened it.
 */
interface SpotlightSource
{
    /**
     * The lines the user may use now.
     *
     * @return list<SpotlightItemData>
     */
    public function items(): array;
}
