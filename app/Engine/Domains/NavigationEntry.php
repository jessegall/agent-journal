<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * One entry of a domain's navigation: a page, or a group of pages.
 */
interface NavigationEntry
{
    /**
     * The icon of its first page; none for a group without pages.
     *
     * @return Option<Icon>
     */
    public function leadingIcon(): Option;
}
