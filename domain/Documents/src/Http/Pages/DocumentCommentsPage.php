<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\QuotePanel;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Http\Layouts\Concerns\HasComments;
use Domain\Documents\Http\Layouts\DocumentPanelPageLayout;
use Domain\Documents\Http\Requests\DocumentCommentsRequest;
use Domain\Documents\Models\Document;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document with the comments on it.
 */
#[TypeScript]
#[QuotePanel]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[PanelComponent('exports/CommentList', CommentsDomain::class)]
#[ChildScreen('comments', 'documents.comments', 'core.editor.comments', Icon::Speech, 20)]
#[PageRequest(DocumentCommentsRequest::class)]
final class DocumentCommentsPage extends DocumentPanelPageLayout
{
    use HasComments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commentedRecord(): RecordReference
    {
        return RecordReference::to(Document::class, $this->request->recordId());
    }
}
