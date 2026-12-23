<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Enums\Icon;
use Attribute;

/**
 * Makes a class a floating card of the page its layout names: a button in the bar of that page, which opens the card over
 * it. A card that does not stay on a phone leaves its place in the bar there and opens from the menu.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChildCard extends ChildPlace
{
    public function __construct(
        string $key,
        string $route,
        string $labelKey,
        Icon $icon,
        int $position,
        public bool $staysOnPhone = true,
    ) {
        parent::__construct($key, $route, $labelKey, $icon, $position);
    }
}
