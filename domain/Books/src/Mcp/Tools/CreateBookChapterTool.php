<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Books\Commands\CreateBookChapter\CreateBookChapterCommand;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Adds a chapter to a book.
 */
#[RequiresSkill('books')]
#[Name('book_chapters_create')]
#[Policy(Book::class, Authorize::Update)]
#[Description('books.mcp.tools.book_chapters_create.description')]
final class CreateBookChapterTool extends CommandTool
{
    protected string $command = CreateBookChapterCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_create.book.description'))
                ->required(),
            'title' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_create.title.description'))
                ->required(),
            'previous' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_create.previous.description')),
        ];
    }
}
