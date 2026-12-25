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
 * Joins a tag into another one: first which one stays, then what moves.
 */
#[DialogComponent('components/dialog/JoinTagDialog')]
final readonly class JoinTagDialog implements PageDialog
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

        return $this->choices->dialogOf($tag->asResource(), __('tags.join_dialog.title', ['name' => $tag->name]), $viewer);
    }
}
