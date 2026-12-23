import HookController from './HookController'
import ShellLineController from './ShellLineController'
import ShellLineReportController from './ShellLineReportController'
import ShellSegmentController from './ShellSegmentController'
import ShellSegmentOutputController from './ShellSegmentOutputController'
import FileChangesController from './FileChangesController'
import RunTextController from './RunTextController'

const Hooks = {
    HookController: Object.assign(HookController, HookController),
    ShellLineController: Object.assign(ShellLineController, ShellLineController),
    ShellLineReportController: Object.assign(ShellLineReportController, ShellLineReportController),
    ShellSegmentController: Object.assign(ShellSegmentController, ShellSegmentController),
    ShellSegmentOutputController: Object.assign(ShellSegmentOutputController, ShellSegmentOutputController),
    FileChangesController: Object.assign(FileChangesController, FileChangesController),
    RunTextController: Object.assign(RunTextController, RunTextController),
}

export default Hooks