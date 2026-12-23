<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\QuotePanel;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Http\Layouts\Concerns\HasComments;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillCommentsRequest;
use Domain\Skills\Models\Skill;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill with the comments on it.
 */
#[TypeScript]
#[QuotePanel]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[PanelComponent('exports/CommentList', CommentsDomain::class)]
#[ChildScreen('comments', 'skills.comments', 'core.editor.comments', Icon::Speech, 20)]
#[PageRequest(SkillCommentsRequest::class)]
final class SkillCommentsPage extends SkillPanelPageLayout
{
    use HasComments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commentedRecord(): RecordReference
    {
        return RecordReference::to(Skill::class, $this->request->recordId());
    }
}
