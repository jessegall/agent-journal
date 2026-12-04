<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Data\AgentRecordPageData;
use App\Support\NumberedPage;

/**
 * One list of the records an agent works with, such as the tasks it holds, which the agent's page shows as a tab.
 * A domain offers one by tagging its class with TAG.
 */
interface AgentRecordList
{
    public const string TAG = 'agents.record-lists';

    /**
     * The list's key, the same in the page's tab and in the loader's input.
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
     * How many records the agent has in the list.
     */
    public function countOf(string $agentId): int;

    /**
     * One page of the agent's records whose lines hold the searched words, newest first.
     */
    public function pageOf(string $agentId, string $search, NumberedPage $page): AgentRecordPageData;
}
