<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Lists the other agents the agent of a chat wrote with, each opening their messages beside the chat.
 */
final readonly class AgentMessageItemReader
{
    /**
     * The group stands below those of the subagents.
     */
    private const int GROUP_POSITION = 100;

    /**
     * How many boxes of the chat are looked through for the agents.
     */
    private const int BOXES_READ = 100;

    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * The agents the chat's agent wrote with, the last first, without those listed as its subagents.
     *
     * @param  string  $chatId
     * @param  list<string>  $listedActorIds
     * @return list<PanelItemData>
     */
    public function itemsOf(string $chatId, array $listedActorIds): array
    {
        $boxes = ChatMark::query()->inInbox($chatId)->messageBoxes()->latest('id')->limit(self::BOXES_READ)->get();
        $items = [];

        foreach ($boxes->unique('subject') as $box) {
            $otherIds = array_diff($this->inboxes->memberActorIds($box->subject), [$box->actor_id, ...$listedActorIds]);

            if ($otherIds !== []) {
                $items[] = $this->itemOf($box, array_values($otherIds));
            }
        }

        return $items;
    }

    /**
     * The other agents of the box by their names, or that they are deleted.
     *
     * @param  ChatMark  $box
     * @param  list<string>  $otherIds
     * @return PanelItemData
     */
    private function itemOf(ChatMark $box, array $otherIds): PanelItemData
    {
        $names = $this->agents->findMany(AgentFilters::forActors($otherIds))
            ->map(static fn (AgentContract $agent): string => $agent->name)
            ->implode(', ');

        $label = $names === '' ? __('chat.pages.subagents.deleted_agent') : $names;
        $address = route('chats.agent-messages.show', ['inbox' => $box->inbox_id, 'record' => $box->subject]);

        return PanelItemData::of($box->subject, $label, Icon::Speech, $address)
            ->inGroup(new ListItemGroupData('messages', __('chat.pages.subagents.messages'), self::GROUP_POSITION, false))
            ->withNote($box->created_at->ago());
    }
}
