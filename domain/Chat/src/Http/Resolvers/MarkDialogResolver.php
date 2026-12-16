<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRecordRequest;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Override;

/**
 * What the one mark the dialog opens shows the viewer, of the chat the address names; a mark of another chat is not
 * found.
 *
 * @implements PageResolver<MarkDialogData>
 */
final readonly class MarkDialogResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private DialogRecordRequest $dialog,
        private CurrentActor $current,
        private MarkRegistry $marks,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): MarkDialogData
    {
        $inbox = $this->request->record();
        $mark = ChatMark::query()->inInbox($inbox->id)->findOrFail($this->dialog->recordId());

        return $this->marks->read($mark, $this->current->actor());
    }
}
