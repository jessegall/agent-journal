<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Support\MarkdownText;
use Domain\Documents\Contracts\Documents\DocumentResolver;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Http\Requests\RevisionPageRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved revision of a document on its own page: the revision and its text as safe HTML.
 */
#[TypeScript]
final class RevisionPage extends Data
{
    public readonly Lazy|RevisionView $revision;

    public readonly Lazy|string $bodyHtml;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(DocumentResolver::class)]
        public readonly DocumentResolver $documents,
        #[Hidden, FromContainer(RevisionPageRequest::class)]
        public readonly RevisionPageRequest $request,
    ) {
        $this->revision = Lazy::closure(fn () => $this->resolveRevision());
        $this->bodyHtml = Lazy::closure(fn () => MarkdownText::body($this->resolveRevision()->body)->toSafeHtml());
    }

    // ----------[ Resolvers ]----------

    private function resolveRevision(): RevisionView
    {
        return $this->documents->revision($this->request->documentNumber(), $this->request->revisionNumber());
    }
}
