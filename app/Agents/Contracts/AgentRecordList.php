<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Data\AgentItemPageData;
use App\Support\NumberedPage;

/**
 * One list of the records an agent works with, such as the tasks it holds, which a tab of the agent's page shows; the
 * domain registers that tab as a child page of the agent's page.
 *
 * @deprecated
 */
interface AgentRecordList
{
    /**
     * The list's key, the same in the page's tab and its address.
     */
    public function key(): string;

    /**
     * The tab's name, such as Tasks.
     */
    public function label(): string;

    /**
     * What the tab says while the agent has none, such as No tasks.
     */
    public function emptyNotice(): string;

    /**
     * The broadcast name of the event that changes the list's records.
     */
    public function changeEvent(): string;

    /**
     * How many records the agent has in the list.
     */
    public function countOf(string $agentId): int;

    /**
     * One page of the agent's records whose lines hold the searched words, newest first.
     */
    public function pageOf(string $agentId, string $search, NumberedPage $page): AgentItemPageData;
}
