<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Carbon\CarbonImmutable;

/**
 * A domain in which a child agent hands in a report on its work.
 */
interface HandedInReportSource
{
    /**
     * Which of the actors handed in a report since the time named for it, by their ids.
     *
     * @param  array<string, CarbonImmutable>  $since  by the id of the actor
     * @return list<string>
     */
    public function actorIdsWithReport(array $since): array;
}
