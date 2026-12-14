import ClearScriptStoreController from './ClearScriptStoreController'
import ClearSharedStoreValueController from './ClearSharedStoreValueController'
import ClearAgentStoreController from './ClearAgentStoreController'
import UpdateScriptController from './UpdateScriptController'
import RepeatScriptTestRunController from './RepeatScriptTestRunController'

const Controllers = {
    ClearScriptStoreController: Object.assign(ClearScriptStoreController, ClearScriptStoreController),
    ClearSharedStoreValueController: Object.assign(ClearSharedStoreValueController, ClearSharedStoreValueController),
    ClearAgentStoreController: Object.assign(ClearAgentStoreController, ClearAgentStoreController),
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    RepeatScriptTestRunController: Object.assign(RepeatScriptTestRunController, RepeatScriptTestRunController),
}

export default Controllers