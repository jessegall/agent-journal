import FormatScriptController from './FormatScriptController'
import ClearScriptStoreController from './ClearScriptStoreController'
import ClearSharedStoreValueController from './ClearSharedStoreValueController'
import ClearAgentStoreController from './ClearAgentStoreController'
import ClearUserStoreController from './ClearUserStoreController'
import UpdateScriptController from './UpdateScriptController'
import RepeatScriptTestRunController from './RepeatScriptTestRunController'

const Controllers = {
    FormatScriptController: Object.assign(FormatScriptController, FormatScriptController),
    ClearScriptStoreController: Object.assign(ClearScriptStoreController, ClearScriptStoreController),
    ClearSharedStoreValueController: Object.assign(ClearSharedStoreValueController, ClearSharedStoreValueController),
    ClearAgentStoreController: Object.assign(ClearAgentStoreController, ClearAgentStoreController),
    ClearUserStoreController: Object.assign(ClearUserStoreController, ClearUserStoreController),
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    RepeatScriptTestRunController: Object.assign(RepeatScriptTestRunController, RepeatScriptTestRunController),
}

export default Controllers