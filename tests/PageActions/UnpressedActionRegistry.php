<?php

declare(strict_types=1);

namespace Tests\PageActions;

/**
 * The actions the walk over the pages does not press, by why. All but those that end a session or show no page bring
 * back their changes in the same way as the others; they only need what the made-up pages lack.
 */
final class UnpressedActionRegistry
{
    /**
     * The names by why they are not pressed.
     *
     * @var array<string, list<string>>
     */
    private const array NAMES = [
        'It ends the session, or begins one, which reads the page of somebody else whole.' => [
            'logout', 'login.store', 'login.code.store', 'join.store',
        ],
        'It goes from one step of a setup to the next, a page of its own.' => [
            'setup.store', 'setup.code.store', 'setup.email.store', 'setup.name.store', 'setup.scan.store',
            'setup.security.store', 'setups.update', 'setup.connect.folder.store', 'setup.connect.local.store',
            'setup.connect.local.destroy', 'setup.connect.github.account.store', 'setup.connect.github.account.choose',
            'setup.connect.github.account.repository.choose', 'setup.connect.github.repositories.store',
        ],
        'It answers what is asked with JSON or a file, and shows no page.' => [
            'chats.read', 'automation_checks.preview', 'automation_choices.show', 'automation_sentences.show',
            'automation_times.show', 'run-texts',
            'scripts.compile', 'scripts.format', 'secrets.open', 'journal-links.exchange', 'journal-links.files.store',
            'plugins.checks.files', 'projects.transfers.store', 'projects.transfers.files', 'projects.transfers.done',
        ],
        'The browser sends it by itself or names what comes back, tested beside its component.' => [
            'chats.open', 'chats.move', 'chats.cards.place', 'chats.agent.update', 'chats.lost-messages.store',
            'drafts.store', 'profiles.update', 'scripts.test-runs.store', 'settings.update', 'settings.reset',
            'texts.files.add',
            'UpdateScriptCommand', 'UpdateProfileCommand', 'UpdateProjectCommand', 'MoveTaskCommand',
            'MoveUserInstructionCommand',
            'MoveAutomationDraftCommand', 'ChangeAutomationDraftCommand', 'UpdateDockItemCommand', 'OpenChatPinCommand',
            'SaveCustomToolCommand', 'TestCustomToolCommand',
            'CreateBookCommand', 'UpdateBookCommand', 'CreateBookChapterCommand', 'UpdateBookChapterCommand',
            'MoveBookChapterCommand', 'DeleteBookChapterCommand', 'PutBackBookChapterCommand', 'CreateBookPageCommand',
            'UpdateBookPageCommand', 'MarkBookPageReadCommand', 'MoveBookPageCommand', 'DeleteBookPageCommand',
            'PutBackBookPageCommand', 'TagRecordsCommand', 'UntagRecordsCommand',
        ],
        'A program sends it, such as a hook, the client in a terminal or a container, and no page.' => [
            'mcp', 'hooks', 'file-changes', 'folder-work.next', 'folder-work.end', 'folder-work.output',
            'shell-segments', 'shell-segments.line', 'shell-segments.output', 'integrations.git.transfer',
            'integrations.git.server.transfer',
            'terminal-processes', 'terminals.chats.continue', 'terminals.chats.reconnect',
            'terminals.chats.withdraw',
            'terminals.commands', 'terminals.context_window', 'terminals.end', 'terminals.login',
            'terminals.menus.choose', 'terminals.menus.settings-choose', 'terminals.menus.transfer-choose',
            'terminals.processes',
            'terminals.sessions', 'terminals.sign', 'terminals.subagents',
            'machines.connect', 'machines.next', 'machines.snapshots', 'projects.bundles.parts.store',
            'projects.bundles.finish', 'projects.bundles.published', 'projects.docker',
        ],
        'It needs a connected machine, with an agent at work on it.' => [
            'ChangeMachineLimitCommand', 'RemoveMachineCommand', 'RenameMachineCommand', 'StopMachineAgentCommand',
            'MoveMachineAgentCommand',
        ],
        'It needs a service, a sign-in at one or a change that waits for it.' => [
            'integrations.git-servers.store',
            'integrations.connect', 'integrations.imports.credentials',
            'integrations.proposals.review', 'integrations.publications.credentials', 'integrations.services.approve',
            'integrations.services.approve-change', 'integrations.services.read-proposed',
            'integrations.services.remote-sign-in', 'integrations.services.save', 'integrations.services.sign-in',
            'integrations.services.read', 'integrations.sentry.read',
            'integrations.approve.store', 'integrations.sign-in-again',
            'integrations.versions.undo', 'journal-tunnels.sign-in', 'journal-tunnels.line.sign-in',
            'SignOutOfTunnelCommand', 'SwitchTunnelServiceCommand', 'CreateTunnelLineCommand',
            'CancelTunnelLineCommand', 'SetChatAccountCommand', 'SetNewChatAccessCommand', 'publications.store',
            'SetUpdateUseCommand',
            'TurnOffChatAccountCommand', 'AddChatRepositoryCommand', 'RemoveChatRepositoryCommand',
            'RestoreChatRepositoryCommand', 'AskForChatRepositoryCommand', 'AnswerRepositoryRequestCommand',
            'DeleteRepositoryGrantCommand', 'LimitChatsCommand',
            'accounts.logins.store', 'accounts.logins.cancel', 'accounts.logins.code', 'UpdateAccountCommand',
            'DeleteIntegrationAccountCommand', 'RenameIntegrationAccountCommand', 'AllowIntegrationChangeCommand',
            'RefuseIntegrationChangeCommand', 'RefuseIntegrationProposalCommand', 'RestoreIntegrationDefinitionCommand',
            'ChooseProjectGithubAccountCommand', 'CreateRepositoryImportCommand',
            'CreateRepositoryPublicationCommand', 'RetryProjectImportCommand', 'CloneProjectRepositoryCommand',
        ],
        'It needs a plugin.' => [
            'plugins.releases.store', 'plugins.releases.approve', 'plugins.findings.give', 'plugins.checks.retry',
            'plugins.checks.store', 'plugins.dashboards.store', 'plugins.projects.settings', 'plugins.projects.apply',
            'CancelPluginCheckCommand', 'CancelPluginReviewCommand', 'StartPluginReviewCommand', 'RunCheckCommand',
            'CheckPluginUpdateCommand', 'DeletePluginCommand', 'SearchFoldersAgainCommand',
            'RevokePluginReleaseCommand', 'SwitchPluginOffCommand', 'SwitchPluginOnCommand',
            'RestoreProjectPluginCommand', 'ChangeProjectPluginAccessCommand', 'UpdateProjectPluginReviewCommand',
            'PressDashboardButtonCommand', 'StopDashboardButtonCommand',
        ],
        'It needs another journal, or a machine of the user that is on.' => [
            'journal-invites.store', 'journal-invites.accept', 'journal-invites.preview', 'WithdrawJournalInviteCommand',
            'journal-links.store', 'journal-links.preview', 'LeaveJournalLinkCommand',
            'ChangeLinkWorkCommand', 'ChooseTunnelCommand', 'CloseTunnelCommand', 'RenewConnectCodeCommand',
            'projects.link', 'projects.link-folder', 'projects.link-agents.store', 'projects.link-agents.end',
            'ChooseProjectTransferCommand', 'KeepLinkedFilesCommand', 'StopFolderAgentsCommand',
            'UnlinkProjectFolderCommand', 'RequestFolderAccessCommand',
            'CancelFolderAccessCommand', 'AllowTerminalChatContinuationCommand', 'DeleteTerminalChatCommand',
            'RefuseTerminalChatContinuationCommand',
            'AskAboutTerminalUpdatesCommand',
        ],
        'It needs a container, a volume, a build or a backup.' => [
            'settings.resources.apply', 'projects.agents.store', 'projects.checkouts.switch', 'projects.new.store',
            'RequestDockerMemoryCommand', 'CancelDockerMemoryCommand', 'RestartDockerCommand', 'TryServiceAgainCommand',
            'ChooseProjectCheckoutCommand', 'CreateProjectCheckoutCommand', 'EndProjectCheckoutCommand',
            'CreateProjectBackupCommand', 'RestoreProjectBackupCommand', 'RestoreProjectLeftoverCommand',
            'CreateProjectStorageCommand', 'CopyProjectStorageCommand', 'DeleteProjectStorageCommand',
            'ReconnectProjectStorageCommand', 'SwitchProjectStorageCommand', 'DeleteScratchVolumeCommand',
            'DeleteUnusedVolumeCommand', 'DeleteUnusedVolumesCommand', 'DeleteEarlierInstallCommand',
            'DeleteProjectCommand',
            'BuildToolkitImageCommand', 'RetryToolkitBuildCommand', 'ImportToolkitArchiveCommand',
            'VerifyToolkitArchiveCommand',
        ],
        'It needs an agent that works, waits or stopped.' => [
            'MarkActorOfflineCommand', 'ResumeTurnDeliveryCommand', 'StartFreshSessionCommand', 'StopDriverRunCommand',
            'CleanUpAgentCommand', 'ForceAgentCleanUpCommand', 'CleanUpFreeAgentsCommand',
            'DismissAgentCommand', 'AllowAddressRequestCommand', 'DenyAddressRequestCommand',
            'LoadPluginProposalCommand', 'ApprovePluginProposalCommand', 'RefusePluginProposalCommand',
            'AnswerWaitingMessagesCommand', 'TryAutomationRunAgainCommand', 'DecideAutomationReachCommand',
        ],
        'It needs a record in another state than the page is opened with, such as an archived chat.' => [
            'UnarchiveInboxCommand', 'RemoveFavoriteChatCommand', 'UnpinChatCommand',
            'DeleteChatPinCommand', 'ReopenCommentCommand',
            'ResolveCommentCommand', 'ApproveScriptCommand', 'DeleteScriptStoreValueCommand',
            'IgnoreHealthAlertCommand', 'ResumeHealthAlertCommand', 'PublishDocumentCommand', 'PublishSkillCommand',
            'ApproveUserInstructionCommand', 'RefuseUserInstructionCommand',
            'PublishUserInstructionCommand', 'TurnOnAutomationDraftCommand', 'HandAutomationDraftCommand',
            'RunAutomationDraftCommand', 'UndoTaskProjectsCommand', 'ArchiveToolkitEntryCommand',
            'RemoveTaskWaitCommand',
        ],
        'It needs a record the journal came with that a user changed or removed.' => [
            'ResetSkillCommand', 'KeepSkillTextCommand', 'TakeBackSkillResetCommand', 'BringBackSkillCommand',
            'ResetShippedInstructionCommand', 'KeepShippedInstructionTextCommand',
            'TakeBackShippedInstructionResetCommand', 'UpdateShippedInstructionCommand', 'ResetProfileCommand',
            'KeepProfileValuesCommand', 'TakeBackProfileResetCommand', 'BringBackProfileCommand',
        ],
        'Its form opens in a dialog the page does not have in its props.' => [
            'automation_wishes.store', 'chats.store', 'profiles.store', 'scripts.create', 'scripts.chat.store',
            'users.store', 'users.delete', 'users.role', 'secret-values', 'AddInboxMemberCommand',
            'RemoveInboxMemberCommand', 'ChangeInboxAccessCommand', 'AddPhaseTaskCommand', 'AssignTaskCommand',
            'BlockTaskCommand', 'ChooseTaskProjectsCommand', 'CreateAutomationCommand', 'CreateAutomationDraftCommand',
            'UpdateAutomationCommand', 'CreateToolkitEntryCommand', 'UpdateToolkitEntryCommand',
            'UpdateToolkitImageCommand', 'SwitchProfileInstructionCommand', 'UndockChatItemsCommand',
            'ShareRecordWithOnlyCommand', 'HandOverRecordCommand', 'HandOverRecordsOfCommand', 'RenameTagCommand',
            'JoinTagsCommand',
        ],
    ];

    /**
     * Every name, whatever the reason.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_merge(...array_values(self::NAMES));
    }
}
