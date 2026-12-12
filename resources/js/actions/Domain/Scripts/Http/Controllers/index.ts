import UpdateScriptController from './UpdateScriptController'
import CreateScriptController from './CreateScriptController'
import CreateScriptRevisionController from './CreateScriptRevisionController'

const Controllers = {
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    CreateScriptController: Object.assign(CreateScriptController, CreateScriptController),
    CreateScriptRevisionController: Object.assign(CreateScriptRevisionController, CreateScriptRevisionController),
}

export default Controllers