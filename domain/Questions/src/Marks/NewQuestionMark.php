<?php

declare(strict_types=1);

namespace Domain\Questions\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Override;

/**
 * The mark of a new question, which shows as its card.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class NewQuestionMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return 'questions.question';
    }

    #[Override]
    public function line(): string
    {
        return __('questions.mark.request');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Help;
    }

    #[Override]
    public function tools(): array
    {
        return [CreateQuestionTool::class];
    }

    #[Override]
    public function label(): Option
    {
        return new Some(__('questions.mark.label'));
    }

    #[Override]
    public function step(): MarkStep
    {
        return MarkStep::Record;
    }
}
