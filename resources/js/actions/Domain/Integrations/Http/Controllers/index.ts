import ShowConnectScriptController from './ShowConnectScriptController'
import ShowCloneCredentialsController from './ShowCloneCredentialsController'
import ShowPushCredentialsController from './ShowPushCredentialsController'
import RelayGitController from './RelayGitController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'
import RenewIntegrationAccountController from './RenewIntegrationAccountController'
import StoreIntegrationTokenController from './StoreIntegrationTokenController'
import ConnectGithubTokenSetupController from './ConnectGithubTokenSetupController'
import CreateRepositoryImportSetupController from './CreateRepositoryImportSetupController'
import ChooseGithubAccountSetupController from './ChooseGithubAccountSetupController'
import RenewConnectCodeController from './RenewConnectCodeController'
import DeleteIntegrationAccountController from './DeleteIntegrationAccountController'

const Controllers = {
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    ShowCloneCredentialsController: Object.assign(ShowCloneCredentialsController, ShowCloneCredentialsController),
    ShowPushCredentialsController: Object.assign(ShowPushCredentialsController, ShowPushCredentialsController),
    RelayGitController: Object.assign(RelayGitController, RelayGitController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
    RenewIntegrationAccountController: Object.assign(RenewIntegrationAccountController, RenewIntegrationAccountController),
    StoreIntegrationTokenController: Object.assign(StoreIntegrationTokenController, StoreIntegrationTokenController),
    ConnectGithubTokenSetupController: Object.assign(ConnectGithubTokenSetupController, ConnectGithubTokenSetupController),
    CreateRepositoryImportSetupController: Object.assign(CreateRepositoryImportSetupController, CreateRepositoryImportSetupController),
    ChooseGithubAccountSetupController: Object.assign(ChooseGithubAccountSetupController, ChooseGithubAccountSetupController),
    RenewConnectCodeController: Object.assign(RenewConnectCodeController, RenewConnectCodeController),
    DeleteIntegrationAccountController: Object.assign(DeleteIntegrationAccountController, DeleteIntegrationAccountController),
}

export default Controllers