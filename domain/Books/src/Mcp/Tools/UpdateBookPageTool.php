<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\BookPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Changes one page of a book.
 */
#[RequiresSkill('books')]
#[Name('book_pages_update')]
#[Policy(BookPage::class, Authorize::Update)]
#[Description('books.mcp.tools.book_pages_update.description')]
final class UpdateBookPageTool extends BookPageWritingTool
{
    protected string $command = UpdateBookPageCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_update.page.description'))
                ->required(),
            'title' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_update.title.description')),
            'body' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_update.body.description')),
            'status' => $schema->string()
                ->enum(BookPageStatus::class)
                ->description(__('books.mcp.tools.book_pages_update.status.description')),
        ];
    }
}
