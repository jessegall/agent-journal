import CreateRepositoryImportController from './CreateRepositoryImportController'
import DeleteIntegrationAccountController from './DeleteIntegrationAccountController'
import ShowConnectScriptController from './ShowConnectScriptController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'

const Controllers = {
    CreateRepositoryImportController: Object.assign(CreateRepositoryImportController, CreateRepositoryImportController),
    DeleteIntegrationAccountController: Object.assign(DeleteIntegrationAccountController, DeleteIntegrationAccountController),
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
}

export default Controllers