<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Enums\Icon;
use Attribute;

/**
 * Makes a page a child of the page its layout names, and says whether that page shows it as a tab; one that is no tab
 * opens from a menu or a link.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChildScreen extends ChildPlace
{
    public function __construct(
        string $key,
        string $route,
        string $labelKey,
        Icon $icon,
        int $position,
        public bool $isTab = true,
    ) {
        parent::__construct($key, $route, $labelKey, $icon, $position);
    }
}
