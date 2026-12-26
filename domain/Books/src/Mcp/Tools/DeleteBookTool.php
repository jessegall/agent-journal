<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Books\Commands\DeleteBook\DeleteBookCommand;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes a book with every page of it.
 */
#[Name('books_delete')]
#[RequiresSkill('books')]
#[Policy(Book::class, Authorize::Delete)]
#[Description('books.mcp.tools.books_delete.description')]
final class DeleteBookTool extends CommandTool
{
    protected string $command = DeleteBookCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.books_delete.book.description'))
                ->required(),
        ];
    }
}
