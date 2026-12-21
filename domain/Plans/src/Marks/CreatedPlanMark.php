<?php

declare(strict_types=1);

namespace Domain\Plans\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Plans\Jobs\MarkNewPlan;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Override;

/**
 * The mark of a plan an agent created, which stands in the chat and opens the plan.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class CreatedPlanMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'plans.created';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('plans.mark.created');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Flag;
    }

    #[Override]
    public function tools(): array
    {
        return [CreatePlanTool::class];
    }

    #[Override]
    public function opensPanel(): bool
    {
        return true;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('plans.mark.created_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkNewPlan::class);
    }
}
