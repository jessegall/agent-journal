<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

/**
 * What cannot be called by itself, under the reason why. One that can be called after all fails the run.
 */
final class UncallableRegistry
{
    private const array NAMES = [
        'The protocol of the tools takes only a POST here, and refuses a GET.' => [
            'GET agent/mcp/v1',
            'GET mcp',
        ],
        'It passes on what a Git host answers, which is outside the journal.' => [
            'GET git/github/{host}/{path?}',
            'GET git/github/{owner}/{repository}/{operation}',
            'GET git/server/{host}/{path}/{operation}',
        ],
        'It needs the other side at work: a journal, a tunnel or a machine that sends its files.' => [
            'GET journal-invites/{code}',
            'GET journal-links/{link}/files/{file}',
            'GET journal-tunnels/line/{code}',
            'GET machine-tunnel/check',
            'GET projects/bundles/{project}/{bundle}/parts/{part}',
            'GET projects/transfers/{transfer}/files',
        ],
        'It goes on with a setup the browser keeps in its session: SetupPageSwitchTest opens it.' => [
            'GET setup/github/command',
            'GET setup/github/connecting',
            'GET setup/local',
            'GET setup/scan',
        ],
        'It gives a file from a disk that a test empties: the tests of the artifacts read it.' => [
            'GET artifact-screens/{screen?}',
            'GET artifacts/{artifact}/versions/{version}/source',
        ],
        'It needs a change an agent prepared at a service: IntegrationPageSwitchTest opens it.' => [
            'GET integrations/changes/{change}',
        ],
        'The protocol of the tools ends no session here, and refuses it.' => [
            'DELETE agent/mcp/v1',
            'DELETE mcp',
        ],
        'It needs the other side at work: a tunnel, a Git host, a service or another journal.' => [
            'ChooseTunnelCommand',
            'CreateRepositoryPublicationCommand',
            'CreateTunnelLineCommand',
            'DELETE git/github/{host}/{path?}',
            'FetchExtensionCommand',
            'PATCH git/github/{host}/{path?}',
            'POST credentials/open',
            'POST git/github/{host}/{path?}',
            'POST integrations/git-servers/{service}',
            'POST integrations/github/connect',
            'POST integrations/imports/credentials',
            'POST integrations/publications/credentials',
            'POST integrations/sentry/read',
            'POST journal-invites',
            'POST journal-invites/accept',
            'POST journal-invites/preview',
            'POST journal-links',
            'POST journal-links/preview',
            'POST journal-tunnels/line',
            'PUT git/github/{host}/{path?}',
            'QUERY git/github/{host}/{path?}',
            'SetUpdateUseCommand',
            'SignOutOfTunnelCommand',
            'SwitchTunnelServiceCommand',
            'integration_actions_call',
            'integration_actions_read',
            'integrations_create',
            'integrations_import',
            'integrations_read',
            'journal_invites_create',
            'journal_links_join',
            'journal_links_leave',
        ],
        'It needs a machine or a container at work, which no test starts.' => [
            'AllowTerminalChatContinuationCommand',
            'CloneProjectRepositoryCommand',
            'CopyProjectStorageCommand',
            'CreateProjectStorageCommand',
            'POST line-tokens/secret/{secret}',
            'POST machines/connect',
            'POST machines/next',
            'POST machines/snapshots',
            'POST plugins/{plugin}/checks/{run}/files',
            'POST setup/folder',
            'POST shell-segments/line',
            'POST terminal/sessions/end',
            'POST terminal/sessions/login',
            'RefuseTerminalChatContinuationCommand',
            'agents_move',
            'folder_read',
            'folder_result',
            'folder_run',
            'folder_stop',
            'folder_write',
            'processes_await',
            'processes_start',
        ],
        'It goes on with a draft or a choice that is kept for a while: its own test makes one.' => [
            'DeleteScratchVolumeCommand',
            'POST integrations/services/{draft}/approve',
            'POST integrations/services/{draft}/approve-change',
            'POST integrations/services/{draft}/read-proposed',
            'POST integrations/services/{draft}/remote-sign-in',
            'POST integrations/services/{draft}/save',
            'POST integrations/services/{draft}/sign-in',
            'POST integrations/{integration}/approve',
            'POST projects/link',
            'POST terminal/menus/v1/settings',
            'POST terminal/menus/v1/start',
            'RunAutomationDraftCommand',
            'TurnOnAutomationDraftCommand',
            'drafts_update',
            'integration_changes_read',
            'journal_confirm',
        ],
        'A journal in development does not do this.' => [
            'POST settings/extensions/versions/{version}/install',
            'POST settings/extensions/{extension}/delete-data',
            'POST settings/extensions/{extension}/uninstall',
            'POST settings/updates/request',
        ],
        'It answers every address that is no page, with that there is none.' => ['GET {fallbackPlaceholder}'],
    ];

    /**
     * Whether the endpoint, the command or the tool with the name cannot be called.
     */
    public static function includes(string $name): bool
    {
        return in_array($name, array_merge(...array_values(self::NAMES)), true);
    }
}
