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
    use MakesArtifactEvents;
    use MakesBookEvents;
    use MakesChatEvents;
    use MakesDraftEvents;
    use MakesJournalLinkEvents;
    use MakesProfileEvents;
    use MakesProjectEvents;
    use MakesRecordEvents;
    use MakesScriptEvents;
    use MakesSettingsEvents;
    use MakesTextEvents;
    use MakesToolkitEvents;

    /**
     * What makes the event happen, one step after another, each named in a few words once it was done.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function happeningsOf(PageEvent $event): Generator
    {
        return match ($event->group()) {
            'AddressRequestEvent' => $this->addressRequestEvents($event),
            'AccountEvent' => $this->accountEvents($event),
            'AccountLoginEvent' => $this->accountLoginEvents(),
            'AgentChangeEvent', 'AgentEvent' => $this->agentEvents($event),
            'AgentCopyEvent' => $this->agentCopyEvents($event),
            'AgentDeletionEvent' => $this->deletedAgentEvents($event),
            'AgentStartEvent' => $this->agentStartEvents($event),
            'AgentWaitChangeEvent' => $this->agentWaitEvents($event),
            'ArtifactEvent' => $this->artifactEvents($event),
            'AutomationDraftEvent' => $this->automationDraftEvents($event),
            'AutomationEvent' => $this->automationEvents($event),
            'BookEvent' => $this->bookEvents($event),
            'BookPageEvent' => $this->bookPageEvents($event),
            'ChatEvent' => $this->chatMarkEvents($event),
            'ChatPinEvent' => $this->chatPinEvents($event),
            'ChatPreferenceEvent' => $this->chatPreferenceEvents($event),
            'ChatStepEvent' => $this->chatStepEvents($event),
            'CommentEvent' => $this->commentEvents($event),
            'DialogDraftEvent' => $this->dialogDraftEvents(),
            'DockItemEvent', 'DockWaitEvent' => $this->dockItemEvents($event),
            'DocumentEvent' => $this->documentEvents($event),
            'DocumentWriterEvent' => $this->reportEvents($event),
            'DomainSwitchEvent' => $this->domainSwitchEvents(),
            'DriverRunEvent', 'DriverRunSessionEvent', 'DriverRunShownEvent', 'DriverRunStateEvent' => $this->runEvents($event),
            'ExtensionEvent' => $this->extensionEvents($event),
            'ExtensionRecordEvent' => $this->extensionEvents($event),
            'ExtensionLookupEvent' => $this->extensionLookupEvents(),
            'FileChangeEvent' => $this->fileChangeEvents($event),
            'HealthEvent' => $this->healthEvents(),
            'HealthMeasureEvent' => $this->healthMeasureEvents($event),
            'InboxArchiveEvent' => $this->archiveEvents($event),
            'InboxEvent' => $this->inboxEvents($event),
            'InboxRenameEvent' => $this->renameEvents($event),
            'IntegrationAccountEvent' => $this->integrationAccountEvents(),
            'JournalInviteEvent' => $this->journalInviteEvents(),
            'JournalLinkEvent' => $this->journalLinkEvents(),
            'JournalTunnelEvent' => $this->journalTunnelEvents(),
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
            'PluginRemovalEvent' => $this->pluginRemovalEvents(),
            'PresenceEvent' => $this->presenceEvents($event),
            'ProcessEvent', 'ProcessLineEvent' => $this->processEvents($event),
            'ProjectEvent', 'ProjectRecordEvent' => $this->projectEvents($event),
            'PublicationEvent' => $this->publicationEvents($event),
            'QuestionEvent' => $this->questionEvents($event),
            'RecordShareEvent' => $this->recordShareEvents($event),
            'ProfileEvent' => $this->profileEvents($event),
            'ProjectCopyEvent' => $this->projectCopyEvents($event),
            'ProjectLeftoverEvent' => $this->projectLeftoverEvents(),
            'ProjectPluginChoiceEvent' => $this->pluginChoiceEvents(),
            'ProviderReadEvent' => $this->providerReadEvents(),
            'RepositoryImportEvent' => $this->repositoryImportEvents(),
            'RepositoryPublicationEvent' => $this->repositoryPublicationEvents($event),
            'RepositoryRequestEvent' => $this->repositoryRequestEvents($event),
            'ScratchVolumeEvent' => $this->scratchVolumeEvents(),
            'ScriptEvent' => $this->scriptEvents($event),
            'ScriptStoreValueEvent' => $this->scriptStoreValueEvents($event),
            'SecretEvent' => $this->secretEvents($event),
            'SettingEvent' => $this->settingEvents(),
            'SetupRunEvent' => $this->setupRunEvents(),
            'SkillEvent' => $this->skillEvents($event),
            'StartedAgentAddedEvent' => $this->addedAgentEvents($event),
            'StartedAgentGoneEvent' => $this->goneAgentEvents($event),
            'StartedAgentWorkEvent' => $this->startedAgentEvents($event),
            'StorageLockEvent' => $this->storageLockEvents($event),
            'StorageWorkEvent' => $this->storageWorkEvents($event),
            'SystemLogEvent' => $this->systemLogEvents(),
            'TagEvent' => $this->tagEvents($event),
            'TaskEvent', 'TaskLogEvent', 'TaskRecordEvent' => $this->taskEvents($event),
            'TerminalChatEvent' => $this->terminalChatEvents(),
            'TerminalSettingsEvent' => $this->terminalSettingsEvents($event),
            'TerminalWaitEvent' => $this->terminalWaitEvents($event),
            'UserInstructionEvent' => $this->userInstructionEvents($event),
            'ToolkitBuildEvent' => $this->toolkitBuildEvents(),
            'ToolkitEntryEvent' => $this->toolkitEntryEvents(),
            'ToolkitImageEvent' => $this->toolkitImageEvents($event),
            'UpdateEvent' => $this->updateEvents(),
            'UploadEvent' => $this->uploadEvents($event),
            'VolumeEvent' => $this->volumeEvents(),
        };
    }
}
