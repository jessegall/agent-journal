<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Puts a chapter at another place in its book.
 */
#[Name('book_chapters_move')]
#[Description('books.mcp.tools.book_chapters_move.description')]
#[UseWords('books.mcp.tools.book_chapters_move.done')]
final class MoveBookChapterTool extends CommandTool
{
    protected string $command = MoveBookChapterCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_move.book.description'))
                ->required(),
            'chapter' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_move.chapter.description'))
                ->required(),
            'previous' => $schema->string()
                ->description(__('books.mcp.tools.book_chapters_move.previous.description')),
        ];
    }
}
