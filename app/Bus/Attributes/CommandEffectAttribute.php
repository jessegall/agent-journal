<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\States\Engine\Enums\CommandEffectType;
use Attribute;

/**
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CommandEffectAttribute
{
    public function __construct(public CommandEffectType $type) {}
}
