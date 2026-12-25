<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * Where a dashboard is shown, such as on a page of its own or beside a chat.
 */
interface DashboardLocation
{
    /**
     * Where the dashboard of the choice opens here.
     */
    public function addressOf(ProjectPluginResource $choice): string;

    /**
     * What stands beside the open dashboard here, with that one marked.
     *
     * @param  ProjectPluginResource  $open
     * @return list<DashboardTabData>
     */
    public function tabsBeside(ProjectPluginResource $open): array;
}
