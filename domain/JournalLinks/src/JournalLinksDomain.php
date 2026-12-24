<?php

declare(strict_types=1);

namespace Domain\JournalLinks;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\JournalLinks\Commands\AcceptJournalInvite\AcceptJournalInviteCommand;
use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\DropJoining\DropJoiningCommand;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\FinishJoining\FinishJoiningCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\MarkLinkAway\MarkLinkAwayCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Http\Extensions\JournalChatConnection;
use Domain\JournalLinks\Http\Extensions\NewSharedChatEntries;
use Domain\JournalLinks\Http\Menus\LeaveChatMenuExtension;
use Domain\JournalLinks\Http\Settings\AddressSettingsBlock;
use Domain\JournalLinks\Jobs\CheckQuietLinks;
use Domain\JournalLinks\Jobs\StartExchanges;
use Domain\JournalLinks\Mcp\Tools\CreateJournalInviteTool;
use Domain\JournalLinks\Mcp\Tools\IndexJournalInvitesTool;
use Domain\JournalLinks\Mcp\Tools\JoinJournalTool;
use Domain\JournalLinks\Mcp\Tools\LeaveJournalTool;
use Domain\JournalLinks\Mcp\Tools\WithdrawJournalInviteTool;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\States\JournalLinksRootState;
use Domain\JournalLinks\States\OutsiderTurnState;
use Domain\JournalLinks\Support\InviteLifetime;
use Domain\JournalLinks\Support\JournalName;
use Domain\JournalLinks\Support\LookForLinkedMessages;
use Domain\JournalLinks\Support\RemoteActorOrigins;
use Domain\JournalLinks\Support\SecretTunnelKeySource;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Domain\Secrets\SecretsDomain;
use Override;

/**
 * The JournalLinks domain: chats that two journals share, each with its own copy.
 */
#[Registers(
    models: [
        'journal-invite' => JournalInvite::class,
        'journal-link' => JournalLink::class,
        'journal-tunnel' => JournalTunnel::class,
    ],
    commands: [
        CreateJournalInviteCommand::class,
        WithdrawJournalInviteCommand::class,
        AcceptJournalInviteCommand::class,
        SyncRemoteMembersCommand::class,
        ReceiveExchangeCommand::class,
        RecordLinkChangeCommand::class,
        NoteFailedExchangeCommand::class,
        MarkLinkAwayCommand::class,
        EndJournalLinkCommand::class,
        LeaveJournalLinkCommand::class,
        ChangeLinkWorkCommand::class,
        StartJoiningCommand::class,
        FinishJoiningCommand::class,
        DropJoiningCommand::class,
        ChooseTunnelCommand::class,
        CloseTunnelCommand::class,
        UpdateTunnelAccessCommand::class,
        RecordTunnelStateCommand::class,
    ],
    states: [JournalLinksRootState::class, OutsiderTurnState::class],
    extensions: [
        RemoteActorOrigins::class,
        LookForLinkedMessages::class,
        StartExchanges::class,
        CheckQuietLinks::class,
        NewSharedChatEntries::class,
        JournalChatConnection::class,
        LeaveChatMenuExtension::class,
        AddressSettingsBlock::class,
        SecretTunnelKeySource::class,
        TunnelKeeper::class,
    ],
    tools: [
        CreateJournalInviteTool::class,
        WithdrawJournalInviteTool::class,
        IndexJournalInvitesTool::class,
        JoinJournalTool::class,
        LeaveJournalTool::class,
    ],
)]
final readonly class JournalLinksDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('journal-links.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('journal-links.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [ChatDomain::class, SecretsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                InviteLifetime::HOURS,
                __('journal-links.settings.invite_hours.label'),
                __('journal-links.settings.invite_hours.description'),
                InviteLifetime::DEFAULT_HOURS,
                __('journal-links.settings.invite_hours.unit'),
            ),
            SettingDeclaration::text(
                JournalName::SETTING,
                __('journal-links.settings.name.label'),
                __('journal-links.settings.name.description'),
                SettingGroup::Domain,
                '',
                '',
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
