<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Books\Commands\UpdateBook\UpdateBookCommand;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Changes what a book is called and is about.
 */
#[Name('books_update')]
#[RequiresSkill('books')]
#[Policy(Book::class, Authorize::Update)]
#[Description('books.mcp.tools.books_update.description')]
final class UpdateBookTool extends CommandTool
{
    protected string $command = UpdateBookCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.books_update.book.description'))
                ->required(),
            'title' => $schema->string()
                ->description(__('books.mcp.tools.books_update.title.description')),
            'summary' => $schema->string()
                ->description(__('books.mcp.tools.books_update.summary.description')),
            'type' => $schema->string()
                ->enum(BookType::class)
                ->description(__('books.mcp.tools.books_update.type.description')),
        ];
    }
}
