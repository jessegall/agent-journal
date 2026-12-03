<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View\Document;

use App\Http\Pages\Attributes\Resolver;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Enums\LibraryTypeFilter;
use Domain\Documents\Http\View\LibraryList;
use Domain\Documents\Http\View\ReportRecordView;
use Domain\Documents\Resolvers\DocumentDraftOfferResolver;
use Domain\Documents\Resolvers\LibraryDocumentsResolver;
use Domain\Documents\Resolvers\LibraryFiltersResolver;
use Domain\Documents\Resolvers\LibraryReportsResolver;
use Domain\Documents\Resolvers\LibraryTypeResolver;
use Domain\Documents\Resolvers\OpenRecordResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Documents page: the library's filters and type, the documents and reports they find, and the document or report
 * open on its own page beside them.
 */
#[TypeScript]
final class DocumentsPage extends Data
{
    public function __construct(
        #[Resolver(LibraryFiltersResolver::class)]
        public readonly DocumentFilters $filters,
        #[Resolver(LibraryTypeResolver::class)]
        public readonly LibraryTypeFilter $type,
        #[Resolver(LibraryDocumentsResolver::class)]
        public readonly LibraryList|null $documents,
        #[Resolver(LibraryReportsResolver::class)]
        public readonly LibraryList|null $reports,
        // Whether an agent can draft a new document after asking a few questions.
        #[Resolver(DocumentDraftOfferResolver::class)]
        public readonly bool $canDraft,
        #[Resolver(OpenRecordResolver::class)]
        public readonly DocumentRecordView|ReportRecordView|null $record,
    ) {}
}
