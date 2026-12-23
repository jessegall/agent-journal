<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\QuotePanel;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Http\Layouts\Concerns\HasComments;
use Domain\Instructions\Http\Layouts\InstructionPanelPageLayout;
use Domain\Instructions\Http\Requests\InstructionCommentsRequest;
use Domain\Instructions\Models\UserInstruction;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An instruction with the comments on it.
 */
#[TypeScript]
#[QuotePanel]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[PanelComponent('exports/CommentList', CommentsDomain::class)]
#[ChildScreen('comments', 'instructions.comments', 'core.editor.comments', Icon::Speech, 20)]
#[PageRequest(InstructionCommentsRequest::class)]
final class InstructionCommentsPage extends InstructionPanelPageLayout
{
    use HasComments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commentedRecord(): RecordReference
    {
        return RecordReference::to(UserInstruction::class, $this->request->recordId());
    }
}
