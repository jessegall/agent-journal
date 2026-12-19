<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Support\RecordAddressReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Models\Memory;
use Illuminate\Container\Container;

/**
 * A memory's actions in its list item's menu and on its reader, built from the model.
 */
final class MemoryActionsData extends RecordActionsData
{
    /**
     * Opening the agent that wrote the memory, then the one change a user makes to a memory, which only agents write:
     * deleting it.
     */
    public static function fromMemory(Memory $memory): self
    {
        $question = __('memory.actions.delete_question');
        $notice = __('memory.actions.deleted');
        $actions = self::of([]);

        foreach (self::openAgentOf($memory) as $open) {
            $actions = $actions->withAction($open);
        }

        return $actions->withDelete(DeleteMemoryCommand::class, $memory->id, $question, $notice);
    }

    /**
     * The action that opens the agent that wrote the memory; none when no agent wrote it.
     *
     * @param  Memory  $memory
     * @return Option<PageActionData>
     */
    private static function openAgentOf(Memory $memory): Option
    {
        $agents = Container::getInstance()->make(AgentsApi::class);
        $addresses = Container::getInstance()->make(RecordAddressReader::class);

        $writer = $agents->findMany(AgentFilters::forActors($memory->actor_id))->first();

        return Option::fromValue($writer)
            ->map(self::referenceOf(...))
            ->flatMap($addresses->openActionOf(...));
    }

    /**
     * The reference to the agent.
     */
    private static function referenceOf(AgentContract $agent): RecordReference
    {
        return RecordReference::to(Agent::class, $agent->id);
    }
}
