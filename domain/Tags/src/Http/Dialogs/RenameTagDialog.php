<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Tags\Data\TagDialogData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\JoinChoiceReader;
use Override;

/**
 * Gives a tag another name, and offers to join it with the tag that has the name already.
 */
#[DialogComponent('components/dialog/RenameTagDialog')]
final readonly class RenameTagDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private CurrentActor $current,
        private JoinChoiceReader $choices,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): TagDialogData
    {
        $viewer = $this->current->actor();
        $tag = Tag::query()->openTo($viewer)->findOrFail($this->request->recordId());

        return $this->choices->dialogOf($tag->asResource(), __('tags.rename_dialog.title'), $viewer);
    }
}
