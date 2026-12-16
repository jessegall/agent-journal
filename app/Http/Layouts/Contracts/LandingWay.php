<?php

declare(strict_types=1);

namespace App\Http\Layouts\Contracts;

use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;

/**
 * A card a domain adds to the landing page of another domain's list page, such as a way to start something new.
 */
interface LandingWay
{
    /**
     * The list page layout whose landing page shows the card, for every page that extends it.
     *
     * @return class-string<ListPageLayout<*>>
     */
    public function page(): string;

    /**
     * The card, with what choosing it does.
     */
    public function way(): WayData;
}
