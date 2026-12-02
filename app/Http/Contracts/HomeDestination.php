<?php

declare(strict_types=1);

namespace App\Http\Contracts;

/**
 * Where Home opens for the viewer: the page a domain makes the journal's front, or none while no domain offers one.
 */
interface HomeDestination
{
    /**
     * The page Home opens; none while no domain makes one the journal's front.
     */
    public function address(): string|null;
}
