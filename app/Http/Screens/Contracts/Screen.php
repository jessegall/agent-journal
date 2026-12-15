<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

/**
 * A screen a person sees, a terminal menu or a page in the browser; for now only what every screen has.
 */
interface Screen
{
    /**
     * The title the screen shows.
     */
    public function title(): string;
}
