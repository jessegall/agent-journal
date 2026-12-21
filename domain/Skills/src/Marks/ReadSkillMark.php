<?php

declare(strict_types=1);

namespace Domain\Skills\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Skills\Jobs\MarkSkillRead;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Override;

/**
 * The mark of a skill an agent read.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class ReadSkillMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return MarkSkillRead::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('skills.mark.read');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Book;
    }

    #[Override]
    public function tools(): array
    {
        return [ReadSkillTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('skills.mark.read_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkSkillRead::class);
    }

    #[Override]
    public function dialog(): Option
    {
        return new Some(SkillDialog::class);
    }
}
