import NarrationController from './NarrationController'
import TerminalWakeController from './TerminalWakeController'
import HookController from './HookController'
import StackInspectionController from './StackInspectionController'

const Hooks = {
    NarrationController: Object.assign(NarrationController, NarrationController),
    TerminalWakeController: Object.assign(TerminalWakeController, TerminalWakeController),
    HookController: Object.assign(HookController, HookController),
    StackInspectionController: Object.assign(StackInspectionController, StackInspectionController),
}

export default Hooks