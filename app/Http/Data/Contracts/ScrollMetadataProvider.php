<?php

declare(strict_types=1);

namespace App\Http\Data\Contracts;

use Inertia\ProvidesScrollMetadata;

/**
 * One page of a long list under its items, which grows by a page as the reader scrolls.
 */
interface ScrollMetadataProvider
{
    /**
     * Where the page sits among the others, for Inertia's infinite scroll.
     */
    public function scroll(): ProvidesScrollMetadata;
}
