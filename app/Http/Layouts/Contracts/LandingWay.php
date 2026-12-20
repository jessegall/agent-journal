<?php

declare(strict_types=1);

namespace App\Http\Layouts\Contracts;

use App\Http\Data\WayData;

/**
 * A card a domain adds to the landing page of another domain's list page, such as a way to start something new. Its
 * LandingOn names the page.
 */
interface LandingWay
{
    /**
     * The card, with what choosing it does.
     */
    public function way(): WayData;
}
