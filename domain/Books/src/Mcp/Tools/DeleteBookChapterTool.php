<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes a chapter with every page in it.
 */
#[RequiresSkill('books')]
#[Name('book_chapters_delete')]
#[Policy(Book::class, Authorize::Update)]
#[Description('books.mcp.tools.book_chapters_delete.description')]
final class DeleteBookChapterTool extends CommandTool
{
    protected string $command = DeleteBookChapterCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_delete.book.description'))
                ->required(),
            'chapter' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_delete.chapter.description'))
                ->required(),
        ];
    }
}
