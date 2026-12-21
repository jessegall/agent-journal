<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Http\Requests\Concerns\ClosesPanelOfMissingRecord;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * A request about the messages between agents open in the panel beside a chat.
 */
final class AgentMessagesRequest extends RecordRequest
{
    use ClosesPanelOfMissingRecord;

    /**
     * The inbox the agents write in; the chat alone when it shows no box of it.
     */
    #[Override]
    public function record(): InboxContract
    {
        $isShown = ChatMark::query()
            ->inInbox((string) $this->route('inbox'))
            ->messageBoxesOf($this->recordId())
            ->exists();

        if (! $isShown) {
            throw $this->closedPanel();
        }

        return $this->makeApi(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only([$this->recordId()]))
            ->sole();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return self::PANEL_PARAMETER;
    }
}
