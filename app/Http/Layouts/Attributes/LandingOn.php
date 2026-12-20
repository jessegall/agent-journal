<?php

declare(strict_types=1);

namespace App\Http\Layouts\Attributes;

use App\Http\Layouts\ListPageLayout;
use Attribute;

/**
 * The list page layout whose landing page shows the card, for every page that extends it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class LandingOn
{
    /**
     * @param  class-string<ListPageLayout<*>>  $page
     */
    public function __construct(public string $page) {}
}
