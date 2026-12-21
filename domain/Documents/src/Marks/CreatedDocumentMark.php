<?php

declare(strict_types=1);

namespace Domain\Documents\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Documents\Jobs\MarkNewDocument;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Override;

/**
 * The mark of a document an agent created, which stands in the chat and opens the document.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class CreatedDocumentMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'documents.created';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('documents.mark.created');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Documents;
    }

    #[Override]
    public function tools(): array
    {
        return [CreateDocumentTool::class];
    }

    #[Override]
    public function opensPanel(): bool
    {
        return true;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('documents.mark.created_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkNewDocument::class);
    }
}
