import ShowProfileDraftController from './ShowProfileDraftController'
import ReadProfileLanguageController from './ReadProfileLanguageController'
import ShowProfileRunController from './ShowProfileRunController'
import Actors from './Actors'
import Agents from './Agents'
import Assignments from './Assignments'
import Links from './Links'
import Communication from './Communication'
import Text from './Text'
import Hooks from './Hooks'
import Web from './Web'
import Drafts from './Drafts'
import Receipts from './Receipts'
import Records from './Records'
import Search from './Search'
import Home from './Home'
import Connections from './Connections'
import Terminal from './Terminal'
import Pages from './Pages'
import ApproveBundlePageController from './ApproveBundlePageController'
import ApproveSamplePageController from './ApproveSamplePageController'
import ApproveProposalPageController from './ApproveProposalPageController'
import RefuseProposalPageController from './RefuseProposalPageController'
import RetireRulePageController from './RetireRulePageController'
import RestoreRulePageController from './RestoreRulePageController'
import StopRunPageController from './StopRunPageController'
import CleanRunPageController from './CleanRunPageController'
import VerifyRestoredOutputPageController from './VerifyRestoredOutputPageController'
import StopLeftoverProcessesPageController from './StopLeftoverProcessesPageController'
import RevokeRunOutcomeAccessPageController from './RevokeRunOutcomeAccessPageController'
import ReassessSegmentOutputPageController from './ReassessSegmentOutputPageController'
import CancelRuleProposalPageController from './CancelRuleProposalPageController'
import CancelShellRequestPageController from './CancelShellRequestPageController'
import ImportRuleProposalsPageController from './ImportRuleProposalsPageController'
import IssueEvidencePermitPageController from './IssueEvidencePermitPageController'
import RevokeShellPermissionsPageController from './RevokeShellPermissionsPageController'
import SaveShellRulePageController from './SaveShellRulePageController'
import ReviseRuleProposalPageController from './ReviseRuleProposalPageController'
import AccountsController from './AccountsController'
import ProfilesController from './ProfilesController'
import Skills from './Skills'
import SetStartDefaultsController from './SetStartDefaultsController'
import RenameAccountController from './RenameAccountController'
import StartSignInController from './StartSignInController'
import SignInAgainController from './SignInAgainController'
import RemoveAccountController from './RemoveAccountController'
import SignInChallengeController from './SignInChallengeController'
import SubmitSignInCodeController from './SubmitSignInCodeController'
import CancelSignInController from './CancelSignInController'
import ProfileScriptController from './ProfileScriptController'
import SettingsController from './SettingsController'
import RequestLogEntryPageController from './RequestLogEntryPageController'
import FactoryResetController from './FactoryResetController'
import SaveSettingsPageController from './SaveSettingsPageController'
import ResetSettingsPageController from './ResetSettingsPageController'
import SwitchSettingsGroupPageController from './SwitchSettingsGroupPageController'
import Setups from './Setups'
import Sharing from './Sharing'

const Controllers = {
    ShowProfileDraftController: Object.assign(ShowProfileDraftController, ShowProfileDraftController),
    ReadProfileLanguageController: Object.assign(ReadProfileLanguageController, ReadProfileLanguageController),
    ShowProfileRunController: Object.assign(ShowProfileRunController, ShowProfileRunController),
    Actors: Object.assign(Actors, Actors),
    Agents: Object.assign(Agents, Agents),
    Assignments: Object.assign(Assignments, Assignments),
    Links: Object.assign(Links, Links),
    Communication: Object.assign(Communication, Communication),
    Text: Object.assign(Text, Text),
    Hooks: Object.assign(Hooks, Hooks),
    Web: Object.assign(Web, Web),
    Drafts: Object.assign(Drafts, Drafts),
    Receipts: Object.assign(Receipts, Receipts),
    Records: Object.assign(Records, Records),
    Search: Object.assign(Search, Search),
    Home: Object.assign(Home, Home),
    Connections: Object.assign(Connections, Connections),
    Terminal: Object.assign(Terminal, Terminal),
    Pages: Object.assign(Pages, Pages),
    ApproveBundlePageController: Object.assign(ApproveBundlePageController, ApproveBundlePageController),
    ApproveSamplePageController: Object.assign(ApproveSamplePageController, ApproveSamplePageController),
    ApproveProposalPageController: Object.assign(ApproveProposalPageController, ApproveProposalPageController),
    RefuseProposalPageController: Object.assign(RefuseProposalPageController, RefuseProposalPageController),
    RetireRulePageController: Object.assign(RetireRulePageController, RetireRulePageController),
    RestoreRulePageController: Object.assign(RestoreRulePageController, RestoreRulePageController),
    StopRunPageController: Object.assign(StopRunPageController, StopRunPageController),
    CleanRunPageController: Object.assign(CleanRunPageController, CleanRunPageController),
    VerifyRestoredOutputPageController: Object.assign(VerifyRestoredOutputPageController, VerifyRestoredOutputPageController),
    StopLeftoverProcessesPageController: Object.assign(StopLeftoverProcessesPageController, StopLeftoverProcessesPageController),
    RevokeRunOutcomeAccessPageController: Object.assign(RevokeRunOutcomeAccessPageController, RevokeRunOutcomeAccessPageController),
    ReassessSegmentOutputPageController: Object.assign(ReassessSegmentOutputPageController, ReassessSegmentOutputPageController),
    CancelRuleProposalPageController: Object.assign(CancelRuleProposalPageController, CancelRuleProposalPageController),
    CancelShellRequestPageController: Object.assign(CancelShellRequestPageController, CancelShellRequestPageController),
    ImportRuleProposalsPageController: Object.assign(ImportRuleProposalsPageController, ImportRuleProposalsPageController),
    IssueEvidencePermitPageController: Object.assign(IssueEvidencePermitPageController, IssueEvidencePermitPageController),
    RevokeShellPermissionsPageController: Object.assign(RevokeShellPermissionsPageController, RevokeShellPermissionsPageController),
    SaveShellRulePageController: Object.assign(SaveShellRulePageController, SaveShellRulePageController),
    ReviseRuleProposalPageController: Object.assign(ReviseRuleProposalPageController, ReviseRuleProposalPageController),
    AccountsController: Object.assign(AccountsController, AccountsController),
    ProfilesController: Object.assign(ProfilesController, ProfilesController),
    Skills: Object.assign(Skills, Skills),
    SetStartDefaultsController: Object.assign(SetStartDefaultsController, SetStartDefaultsController),
    RenameAccountController: Object.assign(RenameAccountController, RenameAccountController),
    StartSignInController: Object.assign(StartSignInController, StartSignInController),
    SignInAgainController: Object.assign(SignInAgainController, SignInAgainController),
    RemoveAccountController: Object.assign(RemoveAccountController, RemoveAccountController),
    SignInChallengeController: Object.assign(SignInChallengeController, SignInChallengeController),
    SubmitSignInCodeController: Object.assign(SubmitSignInCodeController, SubmitSignInCodeController),
    CancelSignInController: Object.assign(CancelSignInController, CancelSignInController),
    ProfileScriptController: Object.assign(ProfileScriptController, ProfileScriptController),
    SettingsController: Object.assign(SettingsController, SettingsController),
    RequestLogEntryPageController: Object.assign(RequestLogEntryPageController, RequestLogEntryPageController),
    FactoryResetController: Object.assign(FactoryResetController, FactoryResetController),
    SaveSettingsPageController: Object.assign(SaveSettingsPageController, SaveSettingsPageController),
    ResetSettingsPageController: Object.assign(ResetSettingsPageController, ResetSettingsPageController),
    SwitchSettingsGroupPageController: Object.assign(SwitchSettingsGroupPageController, SwitchSettingsGroupPageController),
    Setups: Object.assign(Setups, Setups),
    Sharing: Object.assign(Sharing, Sharing),
}

export default Controllers