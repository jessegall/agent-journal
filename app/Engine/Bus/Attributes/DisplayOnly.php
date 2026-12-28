<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * A listener, job, command or event that only draws something, such as a mark: when it fails, the work it describes goes
 * on, and it is never kept to be sent again.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DisplayOnly {}
