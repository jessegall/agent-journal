<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Generator;

/**
 * Makes each event a page listens for happen, by what a user or an agent does in the journal.
 */
trait MakesPageEvents
{
    use MakesAgentEvents;
    use MakesChatEvents;
    use MakesRecordEvents;

    /**
     * What makes the event happen, one step after another, each named in a few words once it was done.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function happeningsOf(PageEvent $event): Generator
    {
        return match ($event->group()) {
            'AccountEvent' => $this->accountEvents($event),
            'AgentChangeEvent', 'AgentEvent' => $this->agentEvents($event),
            'AgentDeletionEvent' => $this->deletedAgentEvents($event),
            'AgentStartEvent' => $this->agentStartEvents($event),
            'AgentWaitChangeEvent' => $this->agentWaitEvents($event),
            'AutomationEvent' => $this->automationEvents($event),
            'ChatEvent' => $this->chatMarkEvents($event),
            'ChatPinEvent' => $this->chatPinEvents($event),
            'ChatPreferenceEvent' => $this->chatPreferenceEvents($event),
            'ChatStepEvent' => $this->chatStepEvents($event),
            'CommentEvent' => $this->commentEvents($event),
            'DialogDraftEvent' => $this->dialogDraftEvents(),
            'DockItemEvent', 'DockWaitEvent' => $this->dockItemEvents($event),
            'DocumentEvent' => $this->documentEvents($event),
            'DocumentWriterEvent' => $this->reportEvents($event),
            'DriverRunEvent', 'DriverRunSessionEvent', 'DriverRunShownEvent', 'DriverRunStateEvent' => $this->runEvents($event),
            'FileChangeEvent' => $this->fileChangeEvents($event),
            'HealthEvent' => $this->healthEvents(),
            'InboxArchiveEvent' => $this->archiveEvents($event),
            'InboxEvent' => $this->inboxEvents($event),
            'IntegrationAccountEvent' => $this->integrationAccountEvents(),
            'LinkEvent' => $this->linkEvents($event),
            'MachineEvent' => $this->machineEvents(),
            'MemoryEvent' => $this->memoryEvents($event),
            'MessageContentEvent' => $this->messageContentEvents($event),
            'MessageCountEvent',
            'MessageEvent',
            'MessageListEvent' => $this->messageEvents($event),
            'MessageLineEvent' => $this->messageLineEvents($event),
            'MessageReactionEvent' => $this->reactionEvents($event),
            'NoteEvent' => $this->noteEvents($event),
            'NotificationEvent' => $this->notificationEvents(),
            'PlanEvent' => $this->planEvents($event),
            'PresenceEvent' => $this->presenceEvents($event),
            'ProcessEvent', 'ProcessLineEvent' => $this->processEvents($event),
            'ProjectEvent', 'ProjectRecordEvent' => $this->projectEvents($event),
            'QuestionEvent' => $this->questionEvents($event),
            'RecordShareEvent' => $this->recordShareEvents($event),
            'ProviderReadEvent' => $this->providerReadEvents(),
            'RepositoryRequestEvent' => $this->repositoryRequestEvents($event),
            'SettingEvent' => $this->settingEvents(),
            'StartedAgentAddedEvent' => $this->addedAgentEvents($event),
            'StartedAgentGoneEvent' => $this->goneAgentEvents($event),
            'StartedAgentWorkEvent' => $this->startedAgentEvents($event),
            'StorageLockEvent' => $this->storageLockEvents($event),
            'StorageWorkEvent' => $this->storageWorkEvents($event),
            'TagEvent' => $this->tagEvents($event),
            'TaskEvent', 'TaskLogEvent', 'TaskRecordEvent' => $this->taskEvents($event),
            'TerminalSettingsEvent' => $this->terminalSettingsEvents($event),
            'TerminalWaitEvent' => $this->terminalWaitEvents($event),
            'UploadEvent' => $this->uploadEvents($event),
        };
    }
}
