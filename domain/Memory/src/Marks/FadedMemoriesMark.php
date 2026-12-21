<?php

declare(strict_types=1);

namespace Domain\Memory\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Memory\Jobs\MarkFadedMemories;
use Override;

/**
 * The mark of what a compaction did to the memories of an agent.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class FadedMemoriesMark extends ToolMark
{
    /**
     * The key of the mark, which is also what happened, as no tool stands behind it.
     */
    public const string KEY = 'memory.faded';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('memory.mark.faded');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkFadedMemories::class);
    }

    #[Override]
    public function dialog(): Option
    {
        return new Some(FadedMemoriesDialog::class);
    }
}
