<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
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
     * The file the address names, read through its chat; not found for a file that is gone.
     */
    #[Override]
    public function record(): UploadContract
    {
        return $this->upload ??= $this->makeApi(InboxesApi::class)
            ->findUploadById($this->recordId())
            ->getOrThrow(new NotFoundHttpException());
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
