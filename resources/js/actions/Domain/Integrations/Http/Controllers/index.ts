import ShowConnectScriptController from './ShowConnectScriptController'
import ShowCloneCredentialsController from './ShowCloneCredentialsController'
import ShowAgentGitCredentialsController from './ShowAgentGitCredentialsController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'
import RenewIntegrationAccountController from './RenewIntegrationAccountController'
import ConnectGithubTokenSetupController from './ConnectGithubTokenSetupController'
import CreateRepositoryImportSetupController from './CreateRepositoryImportSetupController'
import ChooseGithubAccountSetupController from './ChooseGithubAccountSetupController'

const Controllers = {
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    ShowCloneCredentialsController: Object.assign(ShowCloneCredentialsController, ShowCloneCredentialsController),
    ShowAgentGitCredentialsController: Object.assign(ShowAgentGitCredentialsController, ShowAgentGitCredentialsController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
    RenewIntegrationAccountController: Object.assign(RenewIntegrationAccountController, RenewIntegrationAccountController),
    ConnectGithubTokenSetupController: Object.assign(ConnectGithubTokenSetupController, ConnectGithubTokenSetupController),
    CreateRepositoryImportSetupController: Object.assign(CreateRepositoryImportSetupController, CreateRepositoryImportSetupController),
    ChooseGithubAccountSetupController: Object.assign(ChooseGithubAccountSetupController, ChooseGithubAccountSetupController),
}

export default Controllers