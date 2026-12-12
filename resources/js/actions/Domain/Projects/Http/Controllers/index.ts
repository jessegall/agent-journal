import StartLocalProjectSetupController from './StartLocalProjectSetupController'
import CreateProjectController from './CreateProjectController'
import CreateProjectLinkController from './CreateProjectLinkController'
import ShowProjectLinkScriptController from './ShowProjectLinkScriptController'
import UpdateProjectLinkController from './UpdateProjectLinkController'

const Controllers = {
    StartLocalProjectSetupController: Object.assign(StartLocalProjectSetupController, StartLocalProjectSetupController),
    CreateProjectController: Object.assign(CreateProjectController, CreateProjectController),
    CreateProjectLinkController: Object.assign(CreateProjectLinkController, CreateProjectLinkController),
    ShowProjectLinkScriptController: Object.assign(ShowProjectLinkScriptController, ShowProjectLinkScriptController),
    UpdateProjectLinkController: Object.assign(UpdateProjectLinkController, UpdateProjectLinkController),
}

export default Controllers