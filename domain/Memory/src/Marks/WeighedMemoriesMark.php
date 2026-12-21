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
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Override;

/**
 * The mark of the memories an agent weighed.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class WeighedMemoriesMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return MarkMemory::WEIGHED;
    }

    #[Override]
    public function line(): string
    {
        return __('memory.mark.weighed');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function tools(): array
    {
        return [WeighMemoriesTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('memory.mark.weighed_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkMemory::class);
    }
}
