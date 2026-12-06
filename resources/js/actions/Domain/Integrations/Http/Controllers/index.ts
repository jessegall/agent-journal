import IntegrationsController from './IntegrationsController'
import ConnectGithubTokenController from './ConnectGithubTokenController'
import ConnectLocalGithubController from './ConnectLocalGithubController'
import StartGithubDeviceLoginController from './StartGithubDeviceLoginController'
import CheckGithubDeviceLoginController from './CheckGithubDeviceLoginController'
import IssueGithubHandoverController from './IssueGithubHandoverController'
import ImportGithubRepositoryController from './ImportGithubRepositoryController'
import CancelGithubCloneController from './CancelGithubCloneController'
import DisconnectGithubController from './DisconnectGithubController'
import GithubHandoverScriptController from './GithubHandoverScriptController'
import HandOverGithubLoginController from './HandOverGithubLoginController'
import GithubCloneRelayController from './GithubCloneRelayController'

const Controllers = {
    IntegrationsController: Object.assign(IntegrationsController, IntegrationsController),
    ConnectGithubTokenController: Object.assign(ConnectGithubTokenController, ConnectGithubTokenController),
    ConnectLocalGithubController: Object.assign(ConnectLocalGithubController, ConnectLocalGithubController),
    StartGithubDeviceLoginController: Object.assign(StartGithubDeviceLoginController, StartGithubDeviceLoginController),
    CheckGithubDeviceLoginController: Object.assign(CheckGithubDeviceLoginController, CheckGithubDeviceLoginController),
    IssueGithubHandoverController: Object.assign(IssueGithubHandoverController, IssueGithubHandoverController),
    ImportGithubRepositoryController: Object.assign(ImportGithubRepositoryController, ImportGithubRepositoryController),
    CancelGithubCloneController: Object.assign(CancelGithubCloneController, CancelGithubCloneController),
    DisconnectGithubController: Object.assign(DisconnectGithubController, DisconnectGithubController),
    GithubHandoverScriptController: Object.assign(GithubHandoverScriptController, GithubHandoverScriptController),
    HandOverGithubLoginController: Object.assign(HandOverGithubLoginController, HandOverGithubLoginController),
    GithubCloneRelayController: Object.assign(GithubCloneRelayController, GithubCloneRelayController),
}

export default Controllers