import CreateJournalInviteController from './CreateJournalInviteController'
import WithdrawJournalInviteController from './WithdrawJournalInviteController'
import JoinJournalController from './JoinJournalController'
import PreviewJournalController from './PreviewJournalController'
import LeaveJournalLinkController from './LeaveJournalLinkController'
import UpdateTunnelAccessController from './UpdateTunnelAccessController'
import ShowJournalInviteController from './ShowJournalInviteController'
import AcceptJournalInviteController from './AcceptJournalInviteController'
import PreviewJournalInviteController from './PreviewJournalInviteController'
import ExchangeController from './ExchangeController'
import KeepLinkFileController from './KeepLinkFileController'
import GiveLinkFileController from './GiveLinkFileController'

const Controllers = {
    CreateJournalInviteController: Object.assign(CreateJournalInviteController, CreateJournalInviteController),
    WithdrawJournalInviteController: Object.assign(WithdrawJournalInviteController, WithdrawJournalInviteController),
    JoinJournalController: Object.assign(JoinJournalController, JoinJournalController),
    PreviewJournalController: Object.assign(PreviewJournalController, PreviewJournalController),
    LeaveJournalLinkController: Object.assign(LeaveJournalLinkController, LeaveJournalLinkController),
    UpdateTunnelAccessController: Object.assign(UpdateTunnelAccessController, UpdateTunnelAccessController),
    ShowJournalInviteController: Object.assign(ShowJournalInviteController, ShowJournalInviteController),
    AcceptJournalInviteController: Object.assign(AcceptJournalInviteController, AcceptJournalInviteController),
    PreviewJournalInviteController: Object.assign(PreviewJournalInviteController, PreviewJournalInviteController),
    ExchangeController: Object.assign(ExchangeController, ExchangeController),
    KeepLinkFileController: Object.assign(KeepLinkFileController, KeepLinkFileController),
    GiveLinkFileController: Object.assign(GiveLinkFileController, GiveLinkFileController),
}

export default Controllers