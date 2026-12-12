import StartLocalProjectSetupController from './StartLocalProjectSetupController'
import ConnectFolderSetupController from './ConnectFolderSetupController'
import CreateProjectController from './CreateProjectController'
import DeleteProjectController from './DeleteProjectController'
import CreateProjectLinkController from './CreateProjectLinkController'
import ShowProjectLinkScriptController from './ShowProjectLinkScriptController'
import UpdateProjectLinkController from './UpdateProjectLinkController'

const Controllers = {
    StartLocalProjectSetupController: Object.assign(StartLocalProjectSetupController, StartLocalProjectSetupController),
    ConnectFolderSetupController: Object.assign(ConnectFolderSetupController, ConnectFolderSetupController),
    CreateProjectController: Object.assign(CreateProjectController, CreateProjectController),
    DeleteProjectController: Object.assign(DeleteProjectController, DeleteProjectController),
    CreateProjectLinkController: Object.assign(CreateProjectLinkController, CreateProjectLinkController),
    ShowProjectLinkScriptController: Object.assign(ShowProjectLinkScriptController, ShowProjectLinkScriptController),
    UpdateProjectLinkController: Object.assign(UpdateProjectLinkController, UpdateProjectLinkController),
}

export default Controllers