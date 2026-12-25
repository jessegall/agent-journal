<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * What a domain is called in the address of its settings, when that is not its own key.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SettingsAddress
{
    public function __construct(public string $name) {}
}
