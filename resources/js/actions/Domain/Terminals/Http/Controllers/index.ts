import ShowTerminalBundleDigestController from './ShowTerminalBundleDigestController'
import ShowTerminalBundleController from './ShowTerminalBundleController'
import CreateTerminalSessionController from './CreateTerminalSessionController'

const Controllers = {
    ShowTerminalBundleDigestController: Object.assign(ShowTerminalBundleDigestController, ShowTerminalBundleDigestController),
    ShowTerminalBundleController: Object.assign(ShowTerminalBundleController, ShowTerminalBundleController),
    CreateTerminalSessionController: Object.assign(CreateTerminalSessionController, CreateTerminalSessionController),
}

export default Controllers