<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Data\BookContentsData;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\Book;
use Domain\Books\Resources\BookResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Makes a book and answers with its contents, so the agent has the id of each chapter.
 */
#[Name('books_create')]
#[RequiresSkill('books')]
#[Description('books.mcp.tools.books_create.description')]
final class CreateBookTool extends CommandTool
{
    protected string $command = CreateBookCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description(__('books.mcp.tools.books_create.title.description'))
                ->required(),
            'summary' => $schema->string()
                ->description(__('books.mcp.tools.books_create.summary.description'))
                ->required(),
            'type' => $schema->string()
                ->enum(BookType::class)
                ->description(__('books.mcp.tools.books_create.type.description')),
            'chapters' => $schema->array()->items($schema->string())
                ->description(__('books.mcp.tools.books_create.chapters.description')),
            'project' => $schema->string()
                ->description(__('books.mcp.tools.books_create.project.description')),
        ];
    }

    /**
     * The contents of the new book.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof BookResource) {
            return parent::outputOf($result);
        }

        $book = Book::query()->findOrFail($result->id);

        return BookContentsData::fromBook($book);
    }
}
