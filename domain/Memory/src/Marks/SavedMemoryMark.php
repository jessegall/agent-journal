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
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Override;

/**
 * The mark of a memory an agent saved.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class SavedMemoryMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return MarkMemory::SAVED;
    }

    #[Override]
    public function line(): string
    {
        return __('memory.mark.saved');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function tools(): array
    {
        return [CreateMemoryTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('memory.mark.saved_group'));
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
