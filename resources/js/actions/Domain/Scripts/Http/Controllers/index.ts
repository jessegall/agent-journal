import UpdateScriptController from './UpdateScriptController'
import RepeatScriptTestRunController from './RepeatScriptTestRunController'

const Controllers = {
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    RepeatScriptTestRunController: Object.assign(RepeatScriptTestRunController, RepeatScriptTestRunController),
}

export default Controllers