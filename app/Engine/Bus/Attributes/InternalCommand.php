<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * A command only the journal itself dispatches by its class; no page or tool can run it by its name.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class InternalCommand {}
