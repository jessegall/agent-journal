<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Listeners\MarkPanic;
use Domain\Chat\Support\ToolMarkReader;
use Override;

/**
 * The mark of a panic, in which the journal blocks nothing for a few tool uses of an agent it locked out.
 */
final class PanicMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return ToolMarkReader::PANIC;
    }

    #[Override]
    public function line(): string
    {
        return __('chat.mark.panic');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Lock;
    }

    #[Override]
    public function step(): MarkStep
    {
        return MarkStep::Lifecycle;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkPanic::class);
    }
}
