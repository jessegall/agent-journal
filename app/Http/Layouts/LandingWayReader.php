<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Reflector;
use App\Http\Data\WayData;
use App\Http\Layouts\Attributes\LandingOn;
use App\Http\Layouts\Contracts\LandingWay;

/**
 * Reads the cards the enabled domains add to a list page's landing page.
 */
final readonly class LandingWayReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The cards added to the page, in the order the domains are enabled.
     *
     * @param  ListPageLayout<*>  $page
     * @return list<WayData>
     */
    public function waysOf(ListPageLayout $page): array
    {
        $ways = [];

        foreach ($this->journal->extensions()->implementing(LandingWay::class)->all() as $way) {
            if (Reflector::matchesType($page::class, $way->attribute(LandingOn::class)->page)) {
                $ways[] = $way->make()->way();
            }
        }

        return $ways;
    }
}
