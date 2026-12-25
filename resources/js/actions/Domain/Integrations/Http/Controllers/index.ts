import ShowConnectScriptController from './ShowConnectScriptController'
import ShowCloneCredentialsController from './ShowCloneCredentialsController'
import ShowPushCredentialsController from './ShowPushCredentialsController'
import RelayGitController from './RelayGitController'
import RelayGitServerController from './RelayGitServerController'
import RelayGithubApiController from './RelayGithubApiController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'
import RenewIntegrationAccountController from './RenewIntegrationAccountController'
import ConnectGitServerController from './ConnectGitServerController'
import StoreIntegrationTokenController from './StoreIntegrationTokenController'
import ReadServiceController from './ReadServiceController'
import ReadProposedServiceController from './ReadProposedServiceController'
import StoreServiceSignInController from './StoreServiceSignInController'
import StartRemoteSignInController from './StartRemoteSignInController'
import SaveServiceController from './SaveServiceController'
import ApproveServiceController from './ApproveServiceController'
import ApproveChangeController from './ApproveChangeController'
import ReviewProposalController from './ReviewProposalController'
import StartSignInAgainController from './StartSignInAgainController'
import UndoIntegrationVersionController from './UndoIntegrationVersionController'
import FinishRemoteSignInController from './FinishRemoteSignInController'
import ConnectGithubTokenSetupController from './ConnectGithubTokenSetupController'
import CreateRepositoryImportSetupController from './CreateRepositoryImportSetupController'
import ChooseGithubAccountSetupController from './ChooseGithubAccountSetupController'
import ChooseGithubRepositorySetupController from './ChooseGithubRepositorySetupController'
import RenewConnectCodeController from './RenewConnectCodeController'
import DeleteIntegrationAccountController from './DeleteIntegrationAccountController'

const Controllers = {
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    ShowCloneCredentialsController: Object.assign(ShowCloneCredentialsController, ShowCloneCredentialsController),
    ShowPushCredentialsController: Object.assign(ShowPushCredentialsController, ShowPushCredentialsController),
    RelayGitController: Object.assign(RelayGitController, RelayGitController),
    RelayGitServerController: Object.assign(RelayGitServerController, RelayGitServerController),
    RelayGithubApiController: Object.assign(RelayGithubApiController, RelayGithubApiController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
    RenewIntegrationAccountController: Object.assign(RenewIntegrationAccountController, RenewIntegrationAccountController),
    ConnectGitServerController: Object.assign(ConnectGitServerController, ConnectGitServerController),
    StoreIntegrationTokenController: Object.assign(StoreIntegrationTokenController, StoreIntegrationTokenController),
    ReadServiceController: Object.assign(ReadServiceController, ReadServiceController),
    ReadProposedServiceController: Object.assign(ReadProposedServiceController, ReadProposedServiceController),
    StoreServiceSignInController: Object.assign(StoreServiceSignInController, StoreServiceSignInController),
    StartRemoteSignInController: Object.assign(StartRemoteSignInController, StartRemoteSignInController),
    SaveServiceController: Object.assign(SaveServiceController, SaveServiceController),
    ApproveServiceController: Object.assign(ApproveServiceController, ApproveServiceController),
    ApproveChangeController: Object.assign(ApproveChangeController, ApproveChangeController),
    ReviewProposalController: Object.assign(ReviewProposalController, ReviewProposalController),
    StartSignInAgainController: Object.assign(StartSignInAgainController, StartSignInAgainController),
    UndoIntegrationVersionController: Object.assign(UndoIntegrationVersionController, UndoIntegrationVersionController),
    FinishRemoteSignInController: Object.assign(FinishRemoteSignInController, FinishRemoteSignInController),
    ConnectGithubTokenSetupController: Object.assign(ConnectGithubTokenSetupController, ConnectGithubTokenSetupController),
    CreateRepositoryImportSetupController: Object.assign(CreateRepositoryImportSetupController, CreateRepositoryImportSetupController),
    ChooseGithubAccountSetupController: Object.assign(ChooseGithubAccountSetupController, ChooseGithubAccountSetupController),
    ChooseGithubRepositorySetupController: Object.assign(ChooseGithubRepositorySetupController, ChooseGithubRepositorySetupController),
    RenewConnectCodeController: Object.assign(RenewConnectCodeController, RenewConnectCodeController),
    DeleteIntegrationAccountController: Object.assign(DeleteIntegrationAccountController, DeleteIntegrationAccountController),
}

export default Controllers