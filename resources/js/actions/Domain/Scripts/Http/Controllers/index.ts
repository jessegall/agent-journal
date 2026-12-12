import UpdateScriptController from './UpdateScriptController'
import CreateScriptController from './CreateScriptController'
import CreateScriptRevisionController from './CreateScriptRevisionController'
import RepeatScriptTestRunController from './RepeatScriptTestRunController'

const Controllers = {
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    CreateScriptController: Object.assign(CreateScriptController, CreateScriptController),
    CreateScriptRevisionController: Object.assign(CreateScriptRevisionController, CreateScriptRevisionController),
    RepeatScriptTestRunController: Object.assign(RepeatScriptTestRunController, RepeatScriptTestRunController),
}

export default Controllers