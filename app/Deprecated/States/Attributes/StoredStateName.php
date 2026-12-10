<?php

declare(strict_types=1);

namespace App\Deprecated\States\Attributes;

use Attribute;

/**
 * The key a renamed state property keeps in saved frames.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class StoredStateName
{
    public function __construct(public string $name) {}
}
