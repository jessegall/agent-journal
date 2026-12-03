import NarrationController from './NarrationController'
import HookController from './HookController'
import StackInspectionController from './StackInspectionController'

const Hooks = {
    NarrationController: Object.assign(NarrationController, NarrationController),
    HookController: Object.assign(HookController, HookController),
    StackInspectionController: Object.assign(StackInspectionController, StackInspectionController),
}

export default Hooks