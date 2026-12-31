<?php

declare(strict_types=1);

namespace App\Engine\Marks\Attributes;

use Attribute;

#[Attribute]
final class Shown
{
    public function __construct(public readonly string $as = 'card') {}
}
