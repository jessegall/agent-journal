import HookController from './HookController'
import ShellSegmentController from './ShellSegmentController'
import FileChangesController from './FileChangesController'

const Hooks = {
    HookController: Object.assign(HookController, HookController),
    ShellSegmentController: Object.assign(ShellSegmentController, ShellSegmentController),
    FileChangesController: Object.assign(FileChangesController, FileChangesController),
}

export default Hooks