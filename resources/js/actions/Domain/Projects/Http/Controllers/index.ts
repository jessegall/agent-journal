import StartLocalProjectSetupController from './StartLocalProjectSetupController'
import ConnectFolderSetupController from './ConnectFolderSetupController'
import CreateProjectLinkController from './CreateProjectLinkController'
import ShowProjectLinkScriptController from './ShowProjectLinkScriptController'
import UpdateProjectLinkController from './UpdateProjectLinkController'

const Controllers = {
    StartLocalProjectSetupController: Object.assign(StartLocalProjectSetupController, StartLocalProjectSetupController),
    ConnectFolderSetupController: Object.assign(ConnectFolderSetupController, ConnectFolderSetupController),
    CreateProjectLinkController: Object.assign(CreateProjectLinkController, CreateProjectLinkController),
    ShowProjectLinkScriptController: Object.assign(ShowProjectLinkScriptController, ShowProjectLinkScriptController),
    UpdateProjectLinkController: Object.assign(UpdateProjectLinkController, UpdateProjectLinkController),
}

export default Controllers