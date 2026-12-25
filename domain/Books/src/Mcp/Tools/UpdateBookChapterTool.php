<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Books\Commands\UpdateBookChapter\UpdateBookChapterCommand;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives a chapter another title.
 */
#[Name('book_chapters_update')]
#[Description('books.mcp.tools.book_chapters_update.description')]
#[Policy(Book::class, Authorize::Update)]
final class UpdateBookChapterTool extends CommandTool
{
    protected string $command = UpdateBookChapterCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_update.book.description'))
                ->required(),
            'chapter' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_update.chapter.description'))
                ->required(),
            'title' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_update.title.description'))
                ->required(),
        ];
    }
}
