<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\States\Enums\HookType;
use Attribute;

/**
 * Marks the method of a state or behaviour that answers one type of hook call. One that addresses the agent itself, or
 * counts what it does, leaves out the tools of the subagents the agent's driver runs under it.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Hook
{
    public function __construct(public HookType $type, public bool $includesSubagents = true) {}
}
