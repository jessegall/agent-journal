<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers\Concerns;

use Domain\Chat\Data\ChatFileEditDetailsData;

/**
 * Reads the file edits the viewer opened, for a resolver with the page's request and the changes it shows.
 */
trait ReadsFileEditDetails
{
    /**
     * The changes of the files the viewer opened.
     *
     * @return list<ChatFileEditDetailsData>
     */
    public function details(): array
    {
        $keys = $this->request->fileEditKeys();

        if ($keys === []) {
            return [];
        }

        return $this->changes()->details($keys);
    }
}
