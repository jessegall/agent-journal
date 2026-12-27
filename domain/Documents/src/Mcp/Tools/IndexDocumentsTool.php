<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Documents\Http\Filters\DocumentListFilter;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Document>
 */
#[Name('documents_index')]
#[Description('documents.mcp.tools.index.description')]
final class IndexDocumentsTool extends IndexTool
{
    /**
     * {@inheritDoc}
     */
    protected bool $namesOwner = true;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::WITHOUT_PROJECT;
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        return Document::offeredQuery()
            ->withoutBody()
            ->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'abstract' => $record->abstract,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return DocumentListFilter::class;
    }
}
