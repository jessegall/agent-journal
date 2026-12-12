import ShowTerminalBundleDigestController from './ShowTerminalBundleDigestController'
import ShowTerminalBundleController from './ShowTerminalBundleController'
import StartTerminalSessionController from './StartTerminalSessionController'

const Controllers = {
    ShowTerminalBundleDigestController: Object.assign(ShowTerminalBundleDigestController, ShowTerminalBundleDigestController),
    ShowTerminalBundleController: Object.assign(ShowTerminalBundleController, ShowTerminalBundleController),
    StartTerminalSessionController: Object.assign(StartTerminalSessionController, StartTerminalSessionController),
}

export default Controllers