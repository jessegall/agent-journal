<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use Laravel\Mcp\Server\Tool;

/**
 * What one domain adds to the tools of the signed-in actor beside its classes, such as those the plugins of a project
 * declare.
 */
interface ToolExtension
{
    /**
     * The added tools, each with a name no other tool has; none when the actor gets no more than everyone.
     *
     * @return list<Tool>
     */
    public function tools(): array;
}
