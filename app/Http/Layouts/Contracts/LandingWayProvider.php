<?php

declare(strict_types=1);

namespace App\Http\Layouts\Contracts;

/**
 * A domain that adds cards to the landing pages of other domains' list pages.
 */
interface LandingWayProvider
{
    /**
     * The cards the domain adds, in order.
     *
     * @return list<class-string<LandingWay>>
     */
    public function landingWays(): array;
}
