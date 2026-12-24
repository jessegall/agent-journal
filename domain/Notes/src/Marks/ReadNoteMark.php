<?php

declare(strict_types=1);

namespace Domain\Notes\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Notes\Jobs\MarkNoteRead;
use Domain\Notes\Mcp\Tools\ReadNoteTool;
use Override;

/**
 * The mark of a note an agent read, which opens the note.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class ReadNoteMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'notes.read';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('notes.mark.read');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Note;
    }

    #[Override]
    public function tools(): array
    {
        return [ReadNoteTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('notes.mark.read_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkNoteRead::class);
    }
}
