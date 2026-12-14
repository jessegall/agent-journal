import ShowTerminalBundleDigestController from './ShowTerminalBundleDigestController'
import ShowTerminalBundleController from './ShowTerminalBundleController'
import StartTerminalSessionController from './StartTerminalSessionController'
import RequestTerminalChatContinuationController from './RequestTerminalChatContinuationController'
import ReconnectTerminalChatController from './ReconnectTerminalChatController'
import ChooseStartMenuController from './ChooseStartMenuController'
import ShowStartMenuController from './ShowStartMenuController'
import ShowTerminalChatsMenuController from './ShowTerminalChatsMenuController'
import ShowConnectionMenuController from './ShowConnectionMenuController'
import ShowProjectFilesMenuController from './ShowProjectFilesMenuController'
import ShowProfileMenuController from './ShowProfileMenuController'
import WakeTerminalProgramController from './WakeTerminalProgramController'
import SignTerminalChatController from './SignTerminalChatController'
import ShowSettingsMenuController from './ShowSettingsMenuController'
import ChooseSettingsMenuController from './ChooseSettingsMenuController'
import EndTerminalChatController from './EndTerminalChatController'

const Controllers = {
    ShowTerminalBundleDigestController: Object.assign(ShowTerminalBundleDigestController, ShowTerminalBundleDigestController),
    ShowTerminalBundleController: Object.assign(ShowTerminalBundleController, ShowTerminalBundleController),
    StartTerminalSessionController: Object.assign(StartTerminalSessionController, StartTerminalSessionController),
    RequestTerminalChatContinuationController: Object.assign(RequestTerminalChatContinuationController, RequestTerminalChatContinuationController),
    ReconnectTerminalChatController: Object.assign(ReconnectTerminalChatController, ReconnectTerminalChatController),
    ChooseStartMenuController: Object.assign(ChooseStartMenuController, ChooseStartMenuController),
    ShowStartMenuController: Object.assign(ShowStartMenuController, ShowStartMenuController),
    ShowTerminalChatsMenuController: Object.assign(ShowTerminalChatsMenuController, ShowTerminalChatsMenuController),
    ShowConnectionMenuController: Object.assign(ShowConnectionMenuController, ShowConnectionMenuController),
    ShowProjectFilesMenuController: Object.assign(ShowProjectFilesMenuController, ShowProjectFilesMenuController),
    ShowProfileMenuController: Object.assign(ShowProfileMenuController, ShowProfileMenuController),
    WakeTerminalProgramController: Object.assign(WakeTerminalProgramController, WakeTerminalProgramController),
    SignTerminalChatController: Object.assign(SignTerminalChatController, SignTerminalChatController),
    ShowSettingsMenuController: Object.assign(ShowSettingsMenuController, ShowSettingsMenuController),
    ChooseSettingsMenuController: Object.assign(ChooseSettingsMenuController, ChooseSettingsMenuController),
    EndTerminalChatController: Object.assign(EndTerminalChatController, EndTerminalChatController),
}

export default Controllers