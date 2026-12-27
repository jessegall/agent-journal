import HookController from './HookController'
import ShellLineReportController from './ShellLineReportController'
import ShellSegmentController from './ShellSegmentController'
import ShellSegmentOutputController from './ShellSegmentOutputController'
import FileChangeAccessController from './FileChangeAccessController'
import FileChangesController from './FileChangesController'
import RunTextController from './RunTextController'

const Hooks = {
    HookController: Object.assign(HookController, HookController),
    ShellLineReportController: Object.assign(ShellLineReportController, ShellLineReportController),
    ShellSegmentController: Object.assign(ShellSegmentController, ShellSegmentController),
    ShellSegmentOutputController: Object.assign(ShellSegmentOutputController, ShellSegmentOutputController),
    FileChangeAccessController: Object.assign(FileChangeAccessController, FileChangeAccessController),
    FileChangesController: Object.assign(FileChangesController, FileChangesController),
    RunTextController: Object.assign(RunTextController, RunTextController),
}

export default Hooks