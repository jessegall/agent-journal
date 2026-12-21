<?php

declare(strict_types=1);

namespace Domain\Memory\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Override;

/**
 * The mark of a memory an agent edited.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class EditedMemoryMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return MarkMemory::EDITED;
    }

    #[Override]
    public function line(): string
    {
        return __('memory.mark.edited');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function tools(): array
    {
        return [UpdateMemoryTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('memory.mark.edited_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkMemory::class);
    }

    #[Override]
    public function dialog(): Option
    {
        return new Some(MemoryDialog::class);
    }
}
