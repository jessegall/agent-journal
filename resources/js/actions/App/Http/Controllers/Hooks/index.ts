import HookController from './HookController'
import ShellLineController from './ShellLineController'
import ShellSegmentController from './ShellSegmentController'
import FileChangesController from './FileChangesController'

const Hooks = {
    HookController: Object.assign(HookController, HookController),
    ShellLineController: Object.assign(ShellLineController, ShellLineController),
    ShellSegmentController: Object.assign(ShellSegmentController, ShellSegmentController),
    FileChangesController: Object.assign(FileChangesController, FileChangesController),
}

export default Hooks