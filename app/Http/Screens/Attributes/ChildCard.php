<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Enums\Icon;
use Attribute;

/**
 * Makes a class a floating card of the page its layout names: a button in the bar of that page, which opens the card over
 * it. A card in the menu opens from the menu of the page, and has its button only while it is open or needs the viewer.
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
        public bool $isInMenu = false,
    ) {
        parent::__construct($key, $route, $labelKey, $icon, $position);
    }
}
