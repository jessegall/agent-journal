<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Adds a page to a chapter of a book.
 */
#[RequiresSkill('books')]
#[Name('book_pages_create')]
#[Policy(Book::class, Authorize::Update)]
#[Description('books.mcp.tools.book_pages_create.description')]
final class CreateBookPageTool extends BookPageWritingTool
{
    protected string $command = CreateBookPageCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_create.book.description'))
                ->required(),
            'chapter' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_create.chapter.description'))
                ->required(),
            'title' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_create.title.description'))
                ->required(),
            'body' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_create.body.description')),
            'status' => $schema->string()
                ->enum(BookPageStatus::class)
                ->description(__('books.mcp.tools.book_pages_create.status.description')),
            'previous' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_create.previous.description')),
        ];
    }
}
