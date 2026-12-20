<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use Attribute;

/**
 * The name a profile keeps the choices of a grant under, which is also the name of its field in the form.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class GrantKey
{
    public function __construct(public string $key) {}
}
