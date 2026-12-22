<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one file given in a chat.
 */
#[Scoped]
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
        return $this->makeApi(ChatPolicy::class)->view($upload->inboxId);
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
