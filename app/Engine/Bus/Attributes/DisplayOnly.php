<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * A listener, job or command that only draws something, such as a mark: when it fails, the work it describes goes on.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DisplayOnly {}
