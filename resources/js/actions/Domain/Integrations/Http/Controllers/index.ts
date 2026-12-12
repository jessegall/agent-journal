import ShowConnectScriptController from './ShowConnectScriptController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'
import ConnectGithubTokenSetupController from './ConnectGithubTokenSetupController'
import CreateRepositoryImportSetupController from './CreateRepositoryImportSetupController'

const Controllers = {
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
    ConnectGithubTokenSetupController: Object.assign(ConnectGithubTokenSetupController, ConnectGithubTokenSetupController),
    CreateRepositoryImportSetupController: Object.assign(CreateRepositoryImportSetupController, CreateRepositoryImportSetupController),
}

export default Controllers