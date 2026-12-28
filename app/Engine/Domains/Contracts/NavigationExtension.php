<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\Navigation;

/**
 * What a domain changes in the side navigation once every domain gave its pages: their order, the groups they stand in and
 * which of them show.
 */
interface NavigationExtension
{
    /**
     * The navigation as the domain wants it, from what stood in it before.
     */
    public function arrange(Navigation $navigation): Navigation;
}
