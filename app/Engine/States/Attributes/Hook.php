<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\States\Enums\HookType;
use Attribute;

/**
 * Marks the method of a state or behavior that answers one type of hook call.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Hook
{
    public function __construct(public HookType $type) {}
}
