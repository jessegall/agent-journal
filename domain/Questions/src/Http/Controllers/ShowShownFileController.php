<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Data\ShownThingData;
use Domain\Questions\Http\Requests\ShownFileRequest;
use Domain\Questions\Models\Question;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sends a picture or file a question shows to whoever may see the question and read the chat the file stands in.
 */
final readonly class ShowShownFileController
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * The file in place; not found for a question or a chat the viewer may not see, and for a file that is gone.
     */
    public function __invoke(ShownFileRequest $request): StreamedResponse
    {
        return Question::query()->visibleTo($this->current->actor())->whereKey($request->recordId())->option()
            ->flatMap(static fn (Question $question): Option => $question->shownAt(
                $request->version(),
                $request->position(),
            ))
            ->flatMap($this->uploadOf(...))
            ->map(static fn (UploadContract $upload): StreamedResponse => $upload->show())
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The stored file of the record; none when it is no upload, no longer there or in a chat the viewer may not read.
     *
     * @param  ShownThingData  $shown
     * @return Option<UploadContract>
     */
    private function uploadOf(ShownThingData $shown): Option
    {
        $reference = RecordReference::fromText($shown->record);

        if ($reference->type !== 'upload') {
            return Option::fromValue(null);
        }

        return $this->inboxes->findUploadById($reference->id)
            ->filter(static fn (UploadContract $upload): bool => $upload->isStored())
            ->filter($this->isReadByViewer(...));
    }

    /**
     * Whether the viewer reads the chat the file stands in.
     */
    private function isReadByViewer(UploadContract $upload): bool
    {
        $viewer = $this->current->actor();

        return $this->inboxes->exists(InboxFilters::visibleTo($viewer)->only($upload->inboxId));
    }
}
