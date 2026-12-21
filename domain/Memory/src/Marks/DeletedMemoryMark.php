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
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Override;

/**
 * The mark of a memory an agent deleted.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class DeletedMemoryMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return MarkMemory::DELETED;
    }

    #[Override]
    public function line(): string
    {
        return __('memory.mark.deleted');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function tools(): array
    {
        return [DeleteMemoryTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('memory.mark.deleted_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkMemory::class);
    }
}
