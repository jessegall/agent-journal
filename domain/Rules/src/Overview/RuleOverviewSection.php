<?php

declare(strict_types=1);

namespace Domain\Rules\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Rules\Models\Rule;
use Override;

/**
 * The rules that hold in an agent's overview, the oldest first.
 */
final readonly class RuleOverviewSection implements OverviewSection
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('rules.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return Rule::query()->activeOldestFirst()->get()->map(self::lineOf(...))->values()->all();
    }

    /**
     * The line that shows the rule.
     */
    private static function lineOf(Rule $rule): string
    {
        return __('rules.overview.rule', [
            'id' => $rule->id,
            'number' => $rule->number,
            'text' => $rule->text,
        ]);
    }
}
