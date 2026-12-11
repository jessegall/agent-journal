import HookController from './HookController'
import FileChangesController from './FileChangesController'

const Hooks = {
    HookController: Object.assign(HookController, HookController),
    FileChangesController: Object.assign(FileChangesController, FileChangesController),
}

export default Hooks