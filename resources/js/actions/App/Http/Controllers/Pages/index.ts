import ShellRequestsController from './ShellRequestsController'
import ProcessRunsController from './ProcessRunsController'
import SaveProfileSettingsController from './SaveProfileSettingsController'
import ApplyProfileSettingsController from './ApplyProfileSettingsController'
import CheckDraftPageController from './CheckDraftPageController'
import EditDraftPageController from './EditDraftPageController'
import SaveScriptRevisionPageController from './SaveScriptRevisionPageController'
import RunScriptTestController from './RunScriptTestController'
import CancelScriptTestController from './CancelScriptTestController'
import SaveDraftPageController from './SaveDraftPageController'

const Pages = {
    ShellRequestsController: Object.assign(ShellRequestsController, ShellRequestsController),
    ProcessRunsController: Object.assign(ProcessRunsController, ProcessRunsController),
    SaveProfileSettingsController: Object.assign(SaveProfileSettingsController, SaveProfileSettingsController),
    ApplyProfileSettingsController: Object.assign(ApplyProfileSettingsController, ApplyProfileSettingsController),
    CheckDraftPageController: Object.assign(CheckDraftPageController, CheckDraftPageController),
    EditDraftPageController: Object.assign(EditDraftPageController, EditDraftPageController),
    SaveScriptRevisionPageController: Object.assign(SaveScriptRevisionPageController, SaveScriptRevisionPageController),
    RunScriptTestController: Object.assign(RunScriptTestController, RunScriptTestController),
    CancelScriptTestController: Object.assign(CancelScriptTestController, CancelScriptTestController),
    SaveDraftPageController: Object.assign(SaveDraftPageController, SaveDraftPageController),
}

export default Pages