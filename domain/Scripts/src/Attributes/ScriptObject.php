<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use Attribute;

/**
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ScriptObject
{
    public function __construct(public string $key) {}
}
