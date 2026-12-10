<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\HookDecision;

/**
 * The journal's answer to a hook call, with its reason.
 */
final readonly class HookAnswer
{
    public function __construct(public HookDecision $decision, public string $reason) {}
}
