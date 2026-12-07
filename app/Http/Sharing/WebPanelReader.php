<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Data\AgentToolCallInput;
use App\Agents\Data\AgentToolCallsInput;
use App\Http\Loaders\Agents\AgentToolCallLoader;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
use App\Http\Loaders\Shell\NotificationChangesLoader;
use App\Http\Loaders\Shell\NotificationsLoader;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Notifications\Data\NotificationChangesInput;
use App\Notifications\Data\NotificationPageInput;

/**
 * Optional reads for Web's panels.
 */
final readonly class WebPanelReader implements SharedPageDataProvider
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProvider $reads,
        private AgentToolCallLoader $agentToolCall,
        private AgentToolCallsLoader $agentToolCalls,
        private NotificationsLoader $notificationPage,
        private NotificationChangesLoader $notificationChanges,
    ) {}

    public function props(): array
    {
        if ($this->hasNoActingRequest()) {
            return [];
        }

        if ($this->hasMemberAuthority()) {
            return [];
        }

        return [
            'agentToolCall' => $this->reads->portion(AgentToolCallInput::class, $this->agentToolCall->__invoke(...)),
            'agentToolCalls' => $this->reads->portion(AgentToolCallsInput::class, $this->agentToolCalls->__invoke(...)),
            'notificationPage' => $this->reads->portion(NotificationPageInput::class, $this->notificationPage->__invoke(...)),
            'notificationChanges' => $this->reads->portion(NotificationChangesInput::class, $this->notificationChanges->__invoke(...)),
        ];
    }

    private function hasNoActingRequest(): bool
    {
        return ! $this->reads->hasRequest() || ! $this->actors->hasActor();
    }

    private function hasMemberAuthority(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
