<?php

declare(strict_types=1);

namespace Domain\Automation\Attributes;

use Attribute;

/**
 * The key an automation names an action by; it never changes, as every saved automation holds it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ActionKey
{
    public function __construct(public string $value) {}
}
