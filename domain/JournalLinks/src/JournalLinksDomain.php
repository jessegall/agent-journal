<?php

declare(strict_types=1);

namespace Domain\JournalLinks;

use App\Engine\Sessions\Events\HookCalled;
use App\Events\ActorLeft;
use App\Engine\Domains\Attributes\HelpIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Http\Attributes\SettingsAddress;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Chat\ChatDomain;
use Domain\Code\CodeDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\JournalLinks\Commands\AcceptJournalInvite\AcceptJournalInviteCommand;
use Domain\JournalLinks\Commands\CancelTunnelLine\CancelTunnelLineCommand;
use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Commands\DropJoining\DropJoiningCommand;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\FinishJoining\FinishJoiningCommand;
use Domain\JournalLinks\Commands\KeepGuestLine\KeepGuestLineCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\MarkLinkAway\MarkLinkAwayCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Commands\NoteOwnersNotified\NoteOwnersNotifiedCommand;
use Domain\JournalLinks\Commands\NoteTunnelSeen\NoteTunnelSeenCommand;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Commands\RecordTunnelReach\RecordTunnelReachCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Commands\RenewGuestLease\RenewGuestLeaseCommand;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Commands\SignOutOfTunnel\SignOutOfTunnelCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Commands\TakeGuestRequest\TakeGuestRequestCommand;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Events\GuestJoined;
use Domain\JournalLinks\Http\Extensions\GuestComposerTop;
use Domain\JournalLinks\Http\Extensions\GuestNotificationAction;
use Domain\JournalLinks\Http\Extensions\GuestMoments;
use Domain\JournalLinks\Http\Extensions\GuestShareSection;
use Domain\JournalLinks\Http\Extensions\JournalChatConnection;
use Domain\JournalLinks\Http\Extensions\SharedChatEntrySource;
use Domain\JournalLinks\Http\Extensions\SharedEditorChats;
use Domain\JournalLinks\Http\Menus\LeaveChatMenuExtension;
use Domain\JournalLinks\Http\Pages\TunnelsPage;
use Domain\JournalLinks\Http\Settings\SharedChatsBlock;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Http\Support\ArtifactAddressSource;
use Domain\JournalLinks\Http\Support\TunnelProviderSites;
use Domain\JournalLinks\Http\Support\TunnelServiceSource;
use Domain\JournalLinks\Jobs\ExchangeStarter;
use Domain\JournalLinks\Jobs\NotifyOwnersOfClosedTunnel;
use Domain\JournalLinks\Jobs\QuietLinkSweeper;
use Domain\JournalLinks\Jobs\SweepLinkFiles;
use Domain\JournalLinks\Listeners\EndGuestLinksOfDepartedUser;
use Domain\JournalLinks\Listeners\MarkGuestJoined;
use Domain\JournalLinks\Listeners\NotifyInviterOfGuest;
use Domain\JournalLinks\Listeners\StopGuestWorkAtTurnEnd;
use Domain\JournalLinks\Listeners\WriteMachineTunnel;
use Domain\JournalLinks\Mcp\Tools\CreateJournalInviteTool;
use Domain\JournalLinks\Mcp\Tools\IndexJournalInvitesTool;
use Domain\JournalLinks\Mcp\Tools\JoinJournalTool;
use Domain\JournalLinks\Mcp\Tools\LeaveJournalTool;
use Domain\JournalLinks\Mcp\Tools\WithdrawJournalInviteTool;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Overview\OutsideWordsSection;
use Domain\JournalLinks\States\JournalLinksRootState;
use Domain\JournalLinks\States\OutsiderTurnState;
use Domain\JournalLinks\Support\PublicAddressGauge;
use Domain\JournalLinks\Support\ArtifactTunnelLinks;
use Domain\JournalLinks\Support\GuestLeaseKeeper;
use Domain\JournalLinks\Support\GuestLineListener;
use Domain\JournalLinks\Support\GuestLinkListener;
use Domain\JournalLinks\Support\GuestRequestDispatcher;
use Domain\JournalLinks\Support\HeldReplyLimit;
use Domain\JournalLinks\Support\InviteLifetime;
use Domain\JournalLinks\Support\LinkedJournalSender;
use Domain\JournalLinks\Support\LinkedMessageListener;
use Domain\JournalLinks\Support\MachineTunnel;
use Domain\JournalLinks\Support\RemoteActorReader;
use Domain\JournalLinks\Support\SharedPageTunnelLinks;
use Domain\JournalLinks\Support\TunnelMachineAddress;
use Domain\JournalLinks\Tunnels\Ngrok;
use Domain\JournalLinks\Tunnels\Tunler;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Domain\Machines\MachinesDomain;
use Domain\Notifications\NotificationsDomain;
use Override;

/**
 * The JournalLinks domain: chats that two journals share, each with its own copy.
 */
#[HelpIcon(Icon::Users)]
#[SettingsAddress('shared-chats')]
#[Registers(
    models: [
        'journal-guest-link' => GuestLink::class,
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
        SignInToTunnelCommand::class,
        SignOutOfTunnelCommand::class,
        SwitchTunnelServiceCommand::class,
        CreateTunnelLineCommand::class,
        CancelTunnelLineCommand::class,
        RecordTunnelStateCommand::class,
        NoteOwnersNotifiedCommand::class,
        NoteTunnelSeenCommand::class,
        KeepGuestLineCommand::class,
        RenewGuestLeaseCommand::class,
        TakeGuestRequestCommand::class,
        EndGuestLinkCommand::class,
        CreateGuestLinkCommand::class,
        RecordTunnelReachCommand::class,
    ],
    states: [JournalLinksRootState::class, OutsiderTurnState::class],
    pages: [TunnelsPage::class],
    extensions: [
        RemoteActorReader::class,
        LinkedMessageListener::class,
        GuestLineListener::class,
        GuestLinkListener::class,
        ExchangeStarter::class,
        QuietLinkSweeper::class,
        SweepLinkFiles::class,
        NotifyOwnersOfClosedTunnel::class,
        SharedChatEntrySource::class,
        JournalChatConnection::class,
        SharedEditorChats::class,
        LeaveChatMenuExtension::class,
        TunnelsSection::class,
        TunnelServiceSource::class,
        TunnelProviderSites::class,
        ArtifactAddressSource::class,
        GuestShareSection::class,
        GuestComposerTop::class,
        GuestMoments::class,
        GuestNotificationAction::class,
        ArtifactTunnelLinks::class,
        SharedPageTunnelLinks::class,
        SharedChatsBlock::class,
        TunnelKeeper::class,
        GuestLeaseKeeper::class,
        GuestRequestDispatcher::class,
        PublicAddressGauge::class,
        TunnelMachineAddress::class,
        LinkedJournalSender::class,
        Tunler::class,
        Ngrok::class,
        OutsideWordsSection::class,
        HeldReplyLimit::class,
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
            optional: [
                ArtifactsDomain::class,
                ChatDomain::class,
                CodeDomain::class,
                NotificationsDomain::class,
                MachinesDomain::class,
            ],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            SettingUpdated::class => [WriteMachineTunnel::class],
            GuestJoined::class => [NotifyInviterOfGuest::class, MarkGuestJoined::class],
            ActorLeft::class => [EndGuestLinksOfDepartedUser::class],
            HookCalled::class => [StopGuestWorkAtTurnEnd::class],
        ];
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
            MachineTunnel::declaration(),
            SettingDeclaration::number(
                InviteLifetime::HOURS,
                __('journal-links.settings.invite_hours.label'),
                __('journal-links.settings.invite_hours.description'),
                InviteLifetime::DEFAULT_HOURS,
                __('journal-links.settings.invite_hours.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
