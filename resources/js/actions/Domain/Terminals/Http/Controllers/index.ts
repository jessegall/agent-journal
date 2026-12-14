import ShowTerminalBundleDigestController from './ShowTerminalBundleDigestController'
import ShowTerminalBundleController from './ShowTerminalBundleController'
import StartTerminalSessionController from './StartTerminalSessionController'
import ShowStartMenuController from './ShowStartMenuController'

const Controllers = {
    ShowTerminalBundleDigestController: Object.assign(ShowTerminalBundleDigestController, ShowTerminalBundleDigestController),
    ShowTerminalBundleController: Object.assign(ShowTerminalBundleController, ShowTerminalBundleController),
    StartTerminalSessionController: Object.assign(StartTerminalSessionController, StartTerminalSessionController),
    ShowStartMenuController: Object.assign(ShowStartMenuController, ShowStartMenuController),
}

export default Controllers