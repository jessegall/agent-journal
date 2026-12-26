<?php

declare(strict_types=1);

namespace App\Engine\States\Concerns;

use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use Override;

/**
 * For a state that follows the tools of its agent and never says anything about the next one.
 *
 * @phpstan-require-implements ToolRuleSource
 */
trait HasNoToolRules
{
    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        return [];
    }
}
