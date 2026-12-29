<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Support\ChatMarkReader;
use Domain\Chat\Support\ShownToolCallReader;
use Domain\Chat\Support\ToolMarkReader;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What one mark of a chat shows; a mark the viewer may not read is not found.
 */
#[DialogComponent('components/dialog/ChatMarkDialog')]
final readonly class MarkDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private ToolMarkReader $marks,
        private CurrentActor $current,
        private ChatMarkReader $readable,
        private DriverRunStore $runs,
        private ShownToolCallReader $shown,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): MarkDialogData
    {
        $mark = $this->readable->find($this->request->recordId(), $this->current->actor())
            ->getOrThrow(new NotFoundHttpException());

        $dialog = $this->marks->read($mark->asResource(), $mark->sealedContent());

        $call = $mark->toolCallIn($this->runs)->map($this->shownCallOf(...));

        return $call->map($dialog->withToolCall(...))->getOrElse($dialog);
    }

    /**
     * The call of the mark as far as the viewer may read it.
     */
    private function shownCallOf(DriverRunToolCall $call): DriverRunToolCall
    {
        return $this->shown->shownTo($this->current->actor(), [$call])[0];
    }
}
