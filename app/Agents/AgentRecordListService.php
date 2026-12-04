<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Exceptions\AgentRecordListMissing;
use Illuminate\Contracts\Container\Container;

/**
 * The lists of records the switched-on domains offer for an agent's page, in the order they were tagged.
 */
final readonly class AgentRecordListService
{
    public function __construct(private Container $container) {}

    /**
     * @return list<AgentRecordList>
     */
    public function all(): array
    {
        $lists = [];

        foreach ($this->container->tagged(AgentRecordList::TAG) as $list) {
            $lists[] = $list;
        }

        return $lists;
    }

    /**
     * @throws AgentRecordListMissing
     */
    public function named(string $key): AgentRecordList
    {
        foreach ($this->all() as $list) {
            if ($list->key() === $key) {
                return $list;
            }
        }

        throw AgentRecordListMissing::forKey($key);
    }
}
