<?php

declare(strict_types=1);

namespace Domain\Delegation\Triggers;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Mcp\Attributes\StartsAgent;

/**
 * The tools of the journal that start work with another agent.
 */
final readonly class DispatchTools
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * Their names.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return $this->tools->namesWith(StartsAgent::class);
    }
}
