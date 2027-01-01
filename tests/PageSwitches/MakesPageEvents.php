<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Models\Demo;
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
    use MakesMetricEvents;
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
            'AccountEvent', 'AccountListEvent' => $this->accountEvents($event),
            'AccountLoginEvent' => $this->accountLoginEvents(),
            'AgentChangeEvent', 'AgentEvent' => $this->agentEvents($event),
            'AgentCopyEvent' => $this->agentCopyEvents($event),
            'AgentDeletionEvent' => $this->deletedAgentEvents($event),
            'AgentNewsEvent' => $this->untakenNewsEvents($event),
            'AgentStartEvent' => $this->agentStartEvents($event),
            'AgentWaitChangeEvent' => $this->agentWaitEvents($event),
            'ArtifactEvent',
            'ArtifactHeaderEvent',
            'ArtifactScreenEvent',
            'ArtifactVersionEvent',
            'ArtifactReviewEvent',
            'ArtifactLinkEvent',
            'ArtifactChoiceEvent' => $this->artifactEvents($event),
            'ArtifactVisitorCommentEvent' => $this->visitorCommentEvents($event),
            'AutomationDraftEvent' => $this->automationDraftEvents($event),
            'AutomationDraftsEvent' => $this->automationDraftsEvents($event),
            'AutomationEvent' => $this->automationEvents($event),
            'BookEvent' => $this->bookEvents($event),
            'BookPageEvent' => $this->bookPageEvents($event),
            'BookPagesEvent' => $this->bookPagesEvents($event),
            'ChatEvent' => $this->chatMarkEvents($event),
            'ChatPinEvent' => $this->chatPinEvents($event),
            'ChatPreferenceEvent' => $this->chatPreferenceEvents($event),
            'ChatStepEvent' => $this->chatStepEvents($event),
            'CodeCommentEvent' => $this->codeCommentEvents($event),
            'CommentEvent' => $this->commentEvents($event),
            'DemoEvent' => $this->demoEvents($event),
            'DialogDraftEvent' => $this->dialogDraftEvents(),
            'DockItemEvent', 'DockWaitEvent' => $this->dockItemEvents($event),
            'DocumentEvent' => $this->documentEvents($event),
            'DocumentWriterEvent' => $this->reportEvents($event),
            'DomainSwitchEvent' => $this->domainSwitchEvents(),
            'DriverRunEvent', 'DriverRunSessionEvent', 'DriverRunShownEvent', 'DriverRunStateEvent' => $this->runEvents($event),
            'ExtensionEvent' => $this->extensionEvents($event),
            'ExtensionInstallEvent' => $this->extensionInstallEvents($event),
            'ExtensionRecordEvent' => $this->extensionRecordEvents($event),
            'ExtensionLookupEvent' => $this->extensionLookupEvents(),
            'FileChangeEvent' => $this->fileChangeEvents($event),
            'HealthEvent' => $this->healthEvents(),
            'HealthMeasureEvent' => $this->healthMeasureEvents($event),
            'InboxArchiveEvent' => $this->archiveEvents($event),
            'InboxEvent' => $this->inboxEvents($event),
            'InboxMembershipEvent' => $this->inboxMembershipEvents($event),
            'InboxRenameEvent' => $this->renameEvents($event),
            'IntegrationAccountEvent' => $this->integrationAccountEvents(),
            'JournalInviteEvent' => $this->journalInviteEvents(),
            'JournalLinkEvent' => $this->journalLinkEvents(),
            'JournalTunnelEvent' => $this->journalTunnelEvents(),
            'LinkEvent' => $this->linkEvents($event),
            'MachineEvent' => $this->machineEvents(),
            'MachineProgramEvent' => $this->machineProgramEvents(),
            'MachineServiceEvent' => $this->machineServiceEvents(),
            'MachineLineEvent', 'MachineListEvent', 'MachinePresenceEvent', 'MachineRightsEvent', 'MachineRoomEvent' => $this->machineChangeEvents($event),
            'MemoryEvent' => $this->memoryEvents($event),
            'MessageContentEvent' => $this->messageContentEvents($event),
            'MessageCountEvent',
            'MessageEvent',
            'MessageListEvent' => $this->messageEvents($event),
            'MessageLineEvent' => $this->messageLineEvents($event),
            'MessageReactionEvent' => $this->reactionEvents($event),
            'NoteEvent' => $this->noteEvents($event),
            'MetricEvent', 'MetricMoveEvent' => $this->metricEvents($event),
            'NotificationEvent' => $this->notificationEvents($event),
            'PlanEvent' => $this->planEvents($event),
            'PluginRemovalEvent' => $this->pluginRemovalEvents(),
            'PresenceEvent' => $this->presenceEvents($event),
            'ProcessEvent', 'ProcessLineEvent' => $this->processEvents($event),
            'ProjectEvent', 'ProjectRecordEvent' => $this->projectEvents($event),
            'PublicationEvent', 'PublicationStandingEvent' => $this->publicationEvents($event),
            'QuestionEvent' => $this->questionEvents($event),
            'RecordShareEvent', 'RecordTransferEvent' => $this->recordShareEvents($event),
            'ProfileEvent' => $this->profileEvents($event),
            'ProjectCopyEvent' => $this->projectCopyEvents($event),
            'ProjectLeftoverEvent' => $this->projectLeftoverEvents(),
            'ProjectPluginChoiceEvent' => $this->pluginChoiceEvents($event),
            'ProviderReadEvent' => $this->providerReadEvents(),
            'RepositoryImportEvent' => $this->repositoryImportEvents(),
            'RepositoryPublicationEvent' => $this->repositoryPublicationEvents($event),
            'RepositoryRequestEvent' => $this->repositoryRequestEvents($event),
            'ScratchVolumeEvent' => $this->scratchVolumeEvents(),
            'ScriptEvent' => $this->scriptEvents($event),
            'ScriptStoreEvent' => $this->scriptStoreClearEvents($event),
            'ScriptStoreValueEvent' => $this->scriptStoreValueEvents($event),
            'SecretEvent' => $this->secretEvents($event),
            'SettingEvent' => $this->settingEvents(),
            'SharedChatEvent' => $this->sharedChatEvents($event),
            'ShippedInstructionEvent' => $this->shippedInstructionEvents(),
            'SetupRunEvent' => $this->setupRunEvents(),
            'SkillEvent' => $this->skillEvents($event),
            'StartedAgentAddedEvent' => $this->addedAgentEvents($event),
            'StartedAgentGoneEvent' => $this->goneAgentEvents($event),
            'StartedAgentWorkEvent' => $this->startedAgentEvents($event),
            'StorageLockEvent' => $this->storageLockEvents($event),
            'StorageWorkEvent' => $this->storageWorkEvents($event),
            'StorageEvent' => $this->storageEvents(),
            'SystemLogEvent' => $this->systemLogEvents(),
            'TagEvent' => $this->tagEvents($event),
            'TaskEvent', 'TaskLogEvent', 'TaskRecordEvent' => $this->taskEvents($event),
            'MachineRunEvent' => $this->machineRunEvents($event),
            'TerminalChatEvent' => $this->terminalChatEvents(),
            'TerminalSettingsEvent' => $this->terminalSettingsEvents($event),
            'TerminalWaitEvent' => $this->terminalWaitEvents($event),
            'UserInstructionEvent' => $this->userInstructionEvents($event),
            'ToolkitBuildEvent' => $this->toolkitBuildEvents(),
            'ToolkitEntryEvent' => $this->toolkitEntryEvents(),
            'ToolkitImageEvent' => $this->toolkitImageEvents($event),
            'ToolkitImageProposalEvent' => $this->toolkitImageProposalEvents($event),
            'UpdateEvent' => $this->updateEvents(),
            'UploadEvent' => $this->uploadEvents($event),
            'VolumeEvent' => $this->volumeEvents(),
        };
    }

    /**
     * A demo that is stopped.
     *
     * @return Generator<int, string>
     */
    private function demoEvents(PageEvent $event): Generator
    {
        $slug = $event->idOf('slug')->getOrCall($this->demo(...));
        $demo = Demo::query()->where('slug', $slug)->firstOrFail();

        $this->dispatch(new StopDemoCommand($demo->id));

        yield 'a demo is stopped';
    }
}
