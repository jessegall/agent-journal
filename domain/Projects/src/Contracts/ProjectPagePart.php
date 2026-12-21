<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\ProjectPageData;

/**
 * What a domain shows on the page of a project, such as where its files came from or the chats of its agents.
 */
interface ProjectPagePart
{
    /**
     * The page of the project with this domain's part added.
     */
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData;

    /**
     * The event groups that change what this domain adds to the page.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
