import UpdateScriptController from './UpdateScriptController'
import CreateScriptRevisionController from './CreateScriptRevisionController'
import RepeatScriptTestRunController from './RepeatScriptTestRunController'

const Controllers = {
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    CreateScriptRevisionController: Object.assign(CreateScriptRevisionController, CreateScriptRevisionController),
    RepeatScriptTestRunController: Object.assign(RepeatScriptTestRunController, RepeatScriptTestRunController),
}

export default Controllers