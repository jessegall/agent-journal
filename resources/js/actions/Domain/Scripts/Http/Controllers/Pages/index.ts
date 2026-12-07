import ScriptTemplatesController from './ScriptTemplatesController'
import SaveScriptTemplateController from './SaveScriptTemplateController'
import RenameScriptTemplateController from './RenameScriptTemplateController'
import RemoveScriptTemplateController from './RemoveScriptTemplateController'

const Pages = {
    ScriptTemplatesController: Object.assign(ScriptTemplatesController, ScriptTemplatesController),
    SaveScriptTemplateController: Object.assign(SaveScriptTemplateController, SaveScriptTemplateController),
    RenameScriptTemplateController: Object.assign(RenameScriptTemplateController, RenameScriptTemplateController),
    RemoveScriptTemplateController: Object.assign(RemoveScriptTemplateController, RemoveScriptTemplateController),
}

export default Pages