<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one file given in the viewer's chats.
 */
final class UploadRequest extends RecordRequest
{
    /**
     * The file the address names, read through a chat the viewer is shown; not found for any other.
     */
    #[Override]
    public function record(): Upload
    {
        $viewer = $this->container->make(CurrentActor::class)->actor();
        $upload = $this->makeApi(InboxesApi::class)->shownUploadOf($viewer, $this->recordId());

        return $upload->getOrThrow(new NotFoundHttpException());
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
