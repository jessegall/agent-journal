<?php

declare(strict_types=1);

namespace App\Http\Live;

use Attribute;

/**
 * Marks a broadcast whose name is made while it is sent, and which a page is told by the server instead of writing it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class NamedByTheServer {}
