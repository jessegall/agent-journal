import UpdateScriptController from './UpdateScriptController'
import CreateScriptController from './CreateScriptController'

const Controllers = {
    UpdateScriptController: Object.assign(UpdateScriptController, UpdateScriptController),
    CreateScriptController: Object.assign(CreateScriptController, CreateScriptController),
}

export default Controllers