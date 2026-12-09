import SaveProfileSettingsController from './SaveProfileSettingsController'
import ApplyProfileSettingsController from './ApplyProfileSettingsController'
import LoadScriptTemplateController from './LoadScriptTemplateController'
import ValidateDraftPageController from './ValidateDraftPageController'
import EditDraftPageController from './EditDraftPageController'
import SaveScriptRevisionPageController from './SaveScriptRevisionPageController'
import RunScriptTestController from './RunScriptTestController'
import CancelScriptTestController from './CancelScriptTestController'
import SaveDraftPageController from './SaveDraftPageController'

const Pages = {
    SaveProfileSettingsController: Object.assign(SaveProfileSettingsController, SaveProfileSettingsController),
    ApplyProfileSettingsController: Object.assign(ApplyProfileSettingsController, ApplyProfileSettingsController),
    LoadScriptTemplateController: Object.assign(LoadScriptTemplateController, LoadScriptTemplateController),
    ValidateDraftPageController: Object.assign(ValidateDraftPageController, ValidateDraftPageController),
    EditDraftPageController: Object.assign(EditDraftPageController, EditDraftPageController),
    SaveScriptRevisionPageController: Object.assign(SaveScriptRevisionPageController, SaveScriptRevisionPageController),
    RunScriptTestController: Object.assign(RunScriptTestController, RunScriptTestController),
    CancelScriptTestController: Object.assign(CancelScriptTestController, CancelScriptTestController),
    SaveDraftPageController: Object.assign(SaveDraftPageController, SaveDraftPageController),
}

export default Pages