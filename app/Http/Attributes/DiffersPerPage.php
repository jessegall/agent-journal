<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * Marks a prop that a layout declares for all of its pages while each page fills it with something else, such as the
 * list of a tab. The browser never keeps its value for another page.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class DiffersPerPage {}
