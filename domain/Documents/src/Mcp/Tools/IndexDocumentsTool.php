<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Documents\Http\Filters\DocumentListFilter;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Document>
 */
#[Description('documents.mcp.tools.index.description')]
final class IndexDocumentsTool extends IndexTool
{
    protected string $name = 'documents_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Document::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'document' => $record->number,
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
