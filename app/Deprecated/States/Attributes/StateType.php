<?php

declare(strict_types=1);

namespace App\Deprecated\States\Attributes;

use Attribute;

/**
 * A state's own type: the key its frames are saved under and the version of the values it saves, which the builder
 * reads before the state exists.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StateType
{
    public function __construct(public string $key, public int $schemaVersion) {}
}
