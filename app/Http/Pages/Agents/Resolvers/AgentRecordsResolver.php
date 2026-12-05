<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Http\Contracts\ScrollPages;
use App\Http\Layouts\Agents\AgentRecordsPageLayout;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Pages\Agents\AgentRecordPages;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Support\Reflection\Reflector;
use Illuminate\Support\ItemNotFoundException;
use Inertia\ScrollMetadata;

/**
 * The page of the record list the address's tab shows, such as the agent's tasks, that Inertia's infinite scroll grows.
 *
 * @extends Resolver<AgentItemPageData>
 *
 * @implements ScrollPages<AgentItemPageData>
 */
final class AgentRecordsResolver extends Resolver implements ScrollPages
{
    public function __construct(private readonly AgentsRequest $request) {}

    public function resolve(): AgentItemPageData
    {
        return $this->pages()->resolve();
    }

    public function itemsField(): string
    {
        return $this->pages()->itemsField();
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return $this->pages()->pagesAround($page);
    }

    private function pages(): AgentRecordPages
    {
        return new AgentRecordPages($this->shownList(), $this->request);
    }

    /**
     * The record list of the agent's tab the request's route opens; only those tabs name this resolver.
     */
    private function shownList(): AgentRecordList
    {
        foreach (AgentShowPageLayout::childPages() as $tab) {
            if (Reflector::extendsType($tab, AgentRecordsPageLayout::class) && $this->request->routeIs($tab::route())) {
                return $tab::recordList();
            }
        }

        throw new ItemNotFoundException();
    }
}
