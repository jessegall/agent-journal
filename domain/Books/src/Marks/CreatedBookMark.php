<?php

declare(strict_types=1);

namespace Domain\Books\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Books\Jobs\MarkNewBook;
use Domain\Books\Mcp\Tools\CreateBookTool;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Override;

/**
 * The mark of a book an agent made, which stands in the chat and opens the book.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class CreatedBookMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'books.created';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('books.mark.created');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Books;
    }

    #[Override]
    public function tools(): array
    {
        return [CreateBookTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('books.mark.created_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkNewBook::class);
    }
}
