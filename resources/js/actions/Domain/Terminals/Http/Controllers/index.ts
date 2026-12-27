import OfferMachineController from './OfferMachineController'
import ShowMachineLineController from './ShowMachineLineController'
import ConnectMachineController from './ConnectMachineController'
import ReportMachineController from './ReportMachineController'
import CheckMachineNetworkController from './CheckMachineNetworkController'
import StartTerminalSessionController from './StartTerminalSessionController'
import RequestTerminalChatContinuationController from './RequestTerminalChatContinuationController'
import ReconnectTerminalChatController from './ReconnectTerminalChatController'
import WithdrawTerminalChatContinuationController from './WithdrawTerminalChatContinuationController'
import ChooseStartMenuController from './ChooseStartMenuController'
import ShowStartMenuController from './ShowStartMenuController'
import ShowTerminalChatsMenuController from './ShowTerminalChatsMenuController'
import ShowClientCommitController from './ShowClientCommitController'
import ShowClientFilesController from './ShowClientFilesController'
import ShowConnectionMenuController from './ShowConnectionMenuController'
import ShowProjectFilesMenuController from './ShowProjectFilesMenuController'
import ShowTransferMenuController from './ShowTransferMenuController'
import ChooseTransferMenuController from './ChooseTransferMenuController'
import ShowProfileMenuController from './ShowProfileMenuController'
import WakeTerminalDriverController from './WakeTerminalDriverController'
import TakeTerminalProcessWorkController from './TakeTerminalProcessWorkController'
import OpenMachineSnapshotController from './OpenMachineSnapshotController'
import TakeWaitingAgentsController from './TakeWaitingAgentsController'
import SweepTerminalCommandsController from './SweepTerminalCommandsController'
import TakeAgentLoginController from './TakeAgentLoginController'
import ShowContextWindowController from './ShowContextWindowController'
import SignTerminalChatController from './SignTerminalChatController'
import ShowSettingsMenuController from './ShowSettingsMenuController'
import ChooseSettingsMenuController from './ChooseSettingsMenuController'
import EndTerminalChatController from './EndTerminalChatController'

const Controllers = {
    OfferMachineController: Object.assign(OfferMachineController, OfferMachineController),
    ShowMachineLineController: Object.assign(ShowMachineLineController, ShowMachineLineController),
    ConnectMachineController: Object.assign(ConnectMachineController, ConnectMachineController),
    ReportMachineController: Object.assign(ReportMachineController, ReportMachineController),
    CheckMachineNetworkController: Object.assign(CheckMachineNetworkController, CheckMachineNetworkController),
    StartTerminalSessionController: Object.assign(StartTerminalSessionController, StartTerminalSessionController),
    RequestTerminalChatContinuationController: Object.assign(RequestTerminalChatContinuationController, RequestTerminalChatContinuationController),
    ReconnectTerminalChatController: Object.assign(ReconnectTerminalChatController, ReconnectTerminalChatController),
    WithdrawTerminalChatContinuationController: Object.assign(WithdrawTerminalChatContinuationController, WithdrawTerminalChatContinuationController),
    ChooseStartMenuController: Object.assign(ChooseStartMenuController, ChooseStartMenuController),
    ShowStartMenuController: Object.assign(ShowStartMenuController, ShowStartMenuController),
    ShowTerminalChatsMenuController: Object.assign(ShowTerminalChatsMenuController, ShowTerminalChatsMenuController),
    ShowClientCommitController: Object.assign(ShowClientCommitController, ShowClientCommitController),
    ShowClientFilesController: Object.assign(ShowClientFilesController, ShowClientFilesController),
    ShowConnectionMenuController: Object.assign(ShowConnectionMenuController, ShowConnectionMenuController),
    ShowProjectFilesMenuController: Object.assign(ShowProjectFilesMenuController, ShowProjectFilesMenuController),
    ShowTransferMenuController: Object.assign(ShowTransferMenuController, ShowTransferMenuController),
    ChooseTransferMenuController: Object.assign(ChooseTransferMenuController, ChooseTransferMenuController),
    ShowProfileMenuController: Object.assign(ShowProfileMenuController, ShowProfileMenuController),
    WakeTerminalDriverController: Object.assign(WakeTerminalDriverController, WakeTerminalDriverController),
    TakeTerminalProcessWorkController: Object.assign(TakeTerminalProcessWorkController, TakeTerminalProcessWorkController),
    OpenMachineSnapshotController: Object.assign(OpenMachineSnapshotController, OpenMachineSnapshotController),
    TakeWaitingAgentsController: Object.assign(TakeWaitingAgentsController, TakeWaitingAgentsController),
    SweepTerminalCommandsController: Object.assign(SweepTerminalCommandsController, SweepTerminalCommandsController),
    TakeAgentLoginController: Object.assign(TakeAgentLoginController, TakeAgentLoginController),
    ShowContextWindowController: Object.assign(ShowContextWindowController, ShowContextWindowController),
    SignTerminalChatController: Object.assign(SignTerminalChatController, SignTerminalChatController),
    ShowSettingsMenuController: Object.assign(ShowSettingsMenuController, ShowSettingsMenuController),
    ChooseSettingsMenuController: Object.assign(ChooseSettingsMenuController, ChooseSettingsMenuController),
    EndTerminalChatController: Object.assign(EndTerminalChatController, EndTerminalChatController),
}

export default Controllers