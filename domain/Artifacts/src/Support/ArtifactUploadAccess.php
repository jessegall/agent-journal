<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Finds an upload for an actor that may read the chat it is in.
 */
final readonly class ArtifactUploadAccess
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The upload; one that is gone and one of a chat the actor may not read are refused alike.
     */
    public function uploadFor(Actor $actor, string $uploadId, string $path): UploadContract
    {
        foreach ($this->inboxes->findUploadById($uploadId) as $upload) {
            if ($this->inboxes->exists(InboxFilters::visibleTo($actor)->only($upload->inboxId))) {
                return $upload;
            }
        }

        throw ArtifactRefused::uploadMissing($path);
    }
}
