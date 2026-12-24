import CreateJournalInviteController from './CreateJournalInviteController'
import WithdrawJournalInviteController from './WithdrawJournalInviteController'
import JoinJournalController from './JoinJournalController'
import ShowJournalInviteController from './ShowJournalInviteController'
import AcceptJournalInviteController from './AcceptJournalInviteController'
import ExchangeController from './ExchangeController'

const Controllers = {
    CreateJournalInviteController: Object.assign(CreateJournalInviteController, CreateJournalInviteController),
    WithdrawJournalInviteController: Object.assign(WithdrawJournalInviteController, WithdrawJournalInviteController),
    JoinJournalController: Object.assign(JoinJournalController, JoinJournalController),
    ShowJournalInviteController: Object.assign(ShowJournalInviteController, ShowJournalInviteController),
    AcceptJournalInviteController: Object.assign(AcceptJournalInviteController, AcceptJournalInviteController),
    ExchangeController: Object.assign(ExchangeController, ExchangeController),
}

export default Controllers