<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * Says that the value of a prop follows the page that is open, such as the tab whose records it lists, though a layout
 * declares it for all of them. The browser never keeps such a value for another page.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class OfOpenPage {}
