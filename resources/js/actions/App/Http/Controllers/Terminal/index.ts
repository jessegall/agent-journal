import TerminalBundleVersionController from './TerminalBundleVersionController'
import TerminalBundleController from './TerminalBundleController'
import RegisterTerminalSessionController from './RegisterTerminalSessionController'

const Terminal = {
    TerminalBundleVersionController: Object.assign(TerminalBundleVersionController, TerminalBundleVersionController),
    TerminalBundleController: Object.assign(TerminalBundleController, TerminalBundleController),
    RegisterTerminalSessionController: Object.assign(RegisterTerminalSessionController, RegisterTerminalSessionController),
}

export default Terminal