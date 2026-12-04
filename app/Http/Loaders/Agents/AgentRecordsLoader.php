<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Agents\AgentRecordListService;
use App\Agents\Data\AgentRecordPageData;
use App\Agents\Data\AgentRecordsInput;

/**
 * One page of an agent's records in one of its list tabs, searched on the server.
 */
final readonly class AgentRecordsLoader
{
    public function __construct(private AgentRecordListService $lists) {}

    public function __invoke(AgentRecordsInput $input): AgentRecordPageData
    {
        $list = $this->lists->named($input->list);
        $search = trim($input->search);

        return $list->pageOf($input->agentId, $search, $input->numberedPage());
    }
}
