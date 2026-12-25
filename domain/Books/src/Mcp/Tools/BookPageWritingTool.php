<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Books\Dto\SavedBookPage;
use Domain\Books\Models\BookPage;
use Domain\Books\Resources\BookPageResource;
use Override;

/**
 * A tool that writes in a page of a book and answers with the revision it made.
 */
abstract class BookPageWritingTool extends CommandTool
{
    /**
     * The page that was saved, with the number of its newest revision.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof BookPageResource) {
            return parent::outputOf($result);
        }

        $page = BookPage::query()->findOrFail($result->id);

        return SavedBookPage::fromBookPage($page);
    }
}
