<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Support\ChatAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one file given in a chat.
 */
final class UploadRequest extends RecordRequest
{
    /**
     * The file the address names, read once for the request.
     */
    private UploadContract $upload;

    /**
     * The file the address names, read through its chat; not found for a file that is gone or stands in a chat
     * the viewer may not see.
     */
    #[Override]
    public function record(): UploadContract
    {
        return $this->upload ??= $this->makeApi(InboxesApi::class)
            ->findUploadById($this->recordId())
            ->filter($this->isOpenToViewer(...))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * Whether the viewer may see the chat the file was given in.
     */
    private function isOpenToViewer(UploadContract $upload): bool
    {
        $memberIds = $this->makeApi(InboxesApi::class)->memberActorIds($upload->inboxId);

        return $this->makeApi(ChatAccess::class)->isOpenTo($memberIds);
    }

    /**
     * The route value that holds the upload's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'upload';
    }
}
