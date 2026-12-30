<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

/**
 * The values a page reads again for an event that never changes them, each with why it still does. The list only gets
 * shorter.
 */
trait KnownIdleReloads
{
    private const string IDLE_LANDING = 'The landing shows counts and the records changed last: a change that leaves both alone is read for nothing.';

    private const string IDLE_MENU = 'The actions of the menu change with only some events of the group, which has no narrower one.';

    private const string IDLE_RECORD = 'The page shows only some of what the events of the group change, which has no narrower one.';

    private const string IDLE_ROWS = 'The rows show only some of what the events of the group change, which has no narrower one.';

    private const string IDLE_COMPARE = 'The event says one agent fell behind or caught up, and the button stays as it is while others are behind.';

    private const string IDLE_SOURCE = 'Only a screen that leaves something out changes what the source says.';

    private const string IDLE_SECTIONS = 'The sections of every domain are one value, which listens for what each of them shows.';

    /**
     * By the address of the page, the reason by the value and the group of events it is read again for.
     *
     * @var array<string, array<string, string>>
     */
    private const array KNOWN_IDLE = [
        'agents/{agent}' => [
            'reader for AgentEvent' => self::IDLE_RECORD,
            'reader for PublicationEvent' => self::IDLE_RECORD,
            'recordActions for AgentEvent' => self::IDLE_MENU,
            'recordActions for PublicationEvent' => self::IDLE_MENU,
            'recordSettings for AgentEvent' => self::IDLE_MENU,
            'recordSettings for PublicationEvent' => self::IDLE_MENU,
        ],
        'artifacts/{artifact}/versions/{version}/source' => [
            'source for ArtifactScreenEvent' => self::IDLE_SOURCE,
        ],
        'automations/{draft}/draft' => [
            'draft for DriverRunShownEvent' => self::IDLE_RECORD,
        ],
        'books/{book}' => [
            'contents for BookEvent' => self::IDLE_RECORD,
            'contents for BookPageEvent' => self::IDLE_RECORD,
            'contents for BookPagesEvent' => self::IDLE_RECORD,
            'article for BookEvent' => self::IDLE_RECORD,
            'article for BookPageEvent' => self::IDLE_RECORD,
            'article for BookPagesEvent' => self::IDLE_RECORD,
        ],
        'books/{book}/pages/{page}' => [
            'pageState for BookPageEvent' => self::IDLE_RECORD,
        ],
        'books/{book}/pages/{page}/edit' => [
            'text for BookPagesEvent' => self::IDLE_RECORD,
        ],
        'books/{book}/pages/{page}/history' => [
            'versions for BookPagesEvent' => self::IDLE_RECORD,
        ],
        'books/{book}/pages/{page}/revisions/{revision}' => [
            'versions for BookPagesEvent' => self::IDLE_RECORD,
        ],
        'comments' => [
            'landing for CommentEvent' => self::IDLE_LANDING,
        ],
        'comments/{comment}' => [
            'reader for CommentEvent' => self::IDLE_RECORD,
            'recordActions for CommentEvent' => self::IDLE_MENU,
        ],
        'files/{upload}' => [
            'reader for UploadEvent' => self::IDLE_RECORD,
        ],
        'images' => [
            'landing for ToolkitBuildEvent' => self::IDLE_LANDING,
            'landing for ToolkitImageEvent' => self::IDLE_LANDING,
            'results for ToolkitBuildEvent' => self::IDLE_ROWS,
        ],
        'images/{image}' => [
            'image for ToolkitBuildEvent' => self::IDLE_RECORD,
            'image for ToolkitEntryEvent' => self::IDLE_RECORD,
        ],
        'inboxes' => [
            'landing for InboxEvent' => self::IDLE_LANDING,
        ],
        'inboxes/{inbox}' => [
            'recordActions for InboxEvent' => self::IDLE_MENU,
        ],
        'instructions' => [
            'landing for UserInstructionEvent' => self::IDLE_LANDING,
            'pendingAction for PublicationStandingEvent' => self::IDLE_COMPARE,
        ],
        'instructions/built-in/{piece}/details' => [
            'details for SettingEvent' => self::IDLE_RECORD,
        ],
        'instructions/{instruction}' => [
            'text for PublicationStandingEvent' => self::IDLE_COMPARE,
        ],
        'memories' => [
            'landing for MemoryEvent' => self::IDLE_LANDING,
        ],
        'notifications/{notification}' => [
            'reader for NotificationEvent' => self::IDLE_RECORD,
        ],
        'plans' => [
            'landing for RecordTransferEvent' => self::IDLE_LANDING,
            'landing for TaskRecordEvent' => self::IDLE_LANDING,
            'results for TaskRecordEvent' => self::IDLE_ROWS,
        ],
        'plans/{plan}' => [
            'reader for TaskRecordEvent' => self::IDLE_RECORD,
        ],
        'profiles' => [
            'landing for AccountEvent' => self::IDLE_LANDING,
            'landing for ProfileEvent' => self::IDLE_LANDING,
            'results for AccountEvent' => self::IDLE_ROWS,
        ],
        'profiles/new' => [
            'newProfile for ToolkitImageEvent' => self::IDLE_RECORD,
        ],
        'profiles/{profile}' => [
            'profileAgent for ProfileEvent' => self::IDLE_RECORD,
            'recordActions for ProfileEvent' => self::IDLE_MENU,
        ],
        'projects' => [
            'landing for ProjectRecordEvent' => self::IDLE_LANDING,
        ],
        'projects/{project}' => [
            'sections for ArtifactEvent' => self::IDLE_SECTIONS,
            'sections for RepositoryImportEvent' => self::IDLE_SECTIONS,
            'sections for TerminalChatEvent' => self::IDLE_SECTIONS,
            'sections for RepositoryPublicationEvent' => self::IDLE_SECTIONS,
            'sections for IntegrationAccountEvent' => self::IDLE_SECTIONS,
            'sections for StorageLockEvent' => self::IDLE_SECTIONS,
            'sections for PluginRemovalEvent' => self::IDLE_SECTIONS,
            'recordActions for ProjectRecordEvent' => self::IDLE_MENU,
        ],
        'scripts' => [
            'landing for ScriptEvent' => self::IDLE_LANDING,
        ],
        'scripts/{script}/chat/{inbox}' => [
            'agentBar for AgentDeletionEvent' => self::IDLE_RECORD,
        ],
        'scripts/{script}/store' => [
            'store for ScriptEvent' => self::IDLE_RECORD,
        ],
        'secrets' => [
            'landing for SecretEvent' => self::IDLE_LANDING,
        ],
        'secrets/{secret}' => [
            'recordActions for SecretEvent' => self::IDLE_MENU,
        ],
        'settings/extensions' => [
            'extensions for DomainSwitchEvent' => self::IDLE_ROWS,
        ],
        'settings/extensions/{extension}' => [
            'detail for DomainSwitchEvent' => self::IDLE_RECORD,
            'detail for ExtensionRecordEvent' => self::IDLE_RECORD,
        ],
        'settings/health/{measure}' => [
            'healthMeasure for HealthEvent' => self::IDLE_RECORD,
        ],
        'settings/machines' => [
            'lines for MachineLineEvent' => self::IDLE_ROWS,
            'removed for MachineListEvent' => self::IDLE_ROWS,
        ],
        'settings/machines/{machine}' => [
            'allowed for MachineRoomEvent' => self::IDLE_RECORD,
        ],
        'skills' => [
            'landing for SkillEvent' => self::IDLE_LANDING,
            'pendingAction for PublicationStandingEvent' => self::IDLE_COMPARE,
        ],
        'skills/{skill}' => [
            'shipped for SkillEvent' => self::IDLE_RECORD,
            'text for PublicationStandingEvent' => self::IDLE_COMPARE,
        ],
        'tags/{tag}' => [
            'recordActions for TagEvent' => self::IDLE_MENU,
        ],
        'toolkits' => [
            'landing for ToolkitEntryEvent' => self::IDLE_LANDING,
        ],
        'toolkits/tools/{entry}' => [
            'reader for ToolkitEntryEvent' => self::IDLE_RECORD,
            'recordActions for ToolkitEntryEvent' => self::IDLE_MENU,
        ],
        'toolkits/{entry}' => [
            'reader for ToolkitEntryEvent' => self::IDLE_RECORD,
            'recordActions for ToolkitEntryEvent' => self::IDLE_MENU,
        ],
    ];
}
