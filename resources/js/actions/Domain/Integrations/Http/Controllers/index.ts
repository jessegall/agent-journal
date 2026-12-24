import ShowConnectScriptController from './ShowConnectScriptController'
import ShowCloneCredentialsController from './ShowCloneCredentialsController'
import ShowPushCredentialsController from './ShowPushCredentialsController'
import RelayGitController from './RelayGitController'
import RelayGithubApiController from './RelayGithubApiController'
import UpdateIntegrationAccountController from './UpdateIntegrationAccountController'
import RenewIntegrationAccountController from './RenewIntegrationAccountController'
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
import AllowAllActionsInChatController from './AllowAllActionsInChatController'
import StopAllowingAllActionsInChatController from './StopAllowingAllActionsInChatController'
import ChooseChatGithubAccountController from './ChooseChatGithubAccountController'
import StopUsingChatGithubAccountController from './StopUsingChatGithubAccountController'

const Controllers = {
    ShowConnectScriptController: Object.assign(ShowConnectScriptController, ShowConnectScriptController),
    ShowCloneCredentialsController: Object.assign(ShowCloneCredentialsController, ShowCloneCredentialsController),
    ShowPushCredentialsController: Object.assign(ShowPushCredentialsController, ShowPushCredentialsController),
    RelayGitController: Object.assign(RelayGitController, RelayGitController),
    RelayGithubApiController: Object.assign(RelayGithubApiController, RelayGithubApiController),
    UpdateIntegrationAccountController: Object.assign(UpdateIntegrationAccountController, UpdateIntegrationAccountController),
    RenewIntegrationAccountController: Object.assign(RenewIntegrationAccountController, RenewIntegrationAccountController),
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
    AllowAllActionsInChatController: Object.assign(AllowAllActionsInChatController, AllowAllActionsInChatController),
    StopAllowingAllActionsInChatController: Object.assign(StopAllowingAllActionsInChatController, StopAllowingAllActionsInChatController),
    ChooseChatGithubAccountController: Object.assign(ChooseChatGithubAccountController, ChooseChatGithubAccountController),
    StopUsingChatGithubAccountController: Object.assign(StopUsingChatGithubAccountController, StopUsingChatGithubAccountController),
}

export default Controllers