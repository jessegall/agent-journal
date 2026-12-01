<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Drivers\Hooks\Contracts\HookDecider;
use App\Support\Decisions\Decision;
use App\Values\AgentText;
use Closure;

final class ToolBudgetDecider implements HookDecider
{
    /**
     * @param  Closure(): AgentText  $reason
     */
    public static function answer(bool $mustActNow, Closure $reason): Decision
    {
        if ($mustActNow) {
            return Decision::deny($reason());
        }

        return Decision::delegate();
    }
}
