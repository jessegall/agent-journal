<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\Contracts\PreviewableUpload;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\UploadResource;
use Override;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one file given in a chat.
 */
final class UploadRequest extends RecordRequest
{
    /**
     * The file the address names, read through its chat; not found for a file that is gone.
     */
    #[Override]
    public function record(): UploadResource
    {
        $upload = $this->makeApi(InboxesApi::class)->findUpload($this->recordId());

        return $upload->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The file the address names, as a file a page can preview.
     */
    public function previewableUpload(): PreviewableUpload
    {
        $upload = $this->record();

        return $this->makeApi(InboxesApi::class)->previewableUploadOf($upload->inboxId, $upload->id);
    }

    /**
     * The file the address names, shown in the browser or downloaded when it cannot be shown.
     */
    public function shownFile(): StreamedResponse
    {
        $upload = $this->record();

        return $this->makeApi(InboxesApi::class)->showOf($upload->inboxId, $upload->id);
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
