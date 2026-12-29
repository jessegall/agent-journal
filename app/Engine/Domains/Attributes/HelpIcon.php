<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Enums\Icon;
use Attribute;

/**
 * The icon of a domain's help, for one with no entry in the side navigation to take it from.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HelpIcon
{
    public function __construct(public Icon $icon) {}
}
