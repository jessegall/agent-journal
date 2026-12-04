import ProjectsController from './ProjectsController'
import IssueProjectExportAttemptController from './IssueProjectExportAttemptController'
import ConfirmProjectExportAttemptController from './ConfirmProjectExportAttemptController'
import CancelProjectExportAttemptController from './CancelProjectExportAttemptController'
import LocalFolderSearchController from './LocalFolderSearchController'
import ConfirmLocalFolderController from './ConfirmLocalFolderController'
import ConnectProjectFolderController from './ConnectProjectFolderController'
import GiveProjectToAgentController from './GiveProjectToAgentController'
import TakeProjectFromAgentController from './TakeProjectFromAgentController'
import RemoveProjectController from './RemoveProjectController'
import ReattachProjectFolderController from './ReattachProjectFolderController'
import RemoveProjectWorktreeController from './RemoveProjectWorktreeController'
import FolderReportScriptController from './FolderReportScriptController'
import RecordProjectExportPathController from './RecordProjectExportPathController'
import FolderReportStatusController from './FolderReportStatusController'

const Connections = {
    ProjectsController: Object.assign(ProjectsController, ProjectsController),
    IssueProjectExportAttemptController: Object.assign(IssueProjectExportAttemptController, IssueProjectExportAttemptController),
    ConfirmProjectExportAttemptController: Object.assign(ConfirmProjectExportAttemptController, ConfirmProjectExportAttemptController),
    CancelProjectExportAttemptController: Object.assign(CancelProjectExportAttemptController, CancelProjectExportAttemptController),
    LocalFolderSearchController: Object.assign(LocalFolderSearchController, LocalFolderSearchController),
    ConfirmLocalFolderController: Object.assign(ConfirmLocalFolderController, ConfirmLocalFolderController),
    ConnectProjectFolderController: Object.assign(ConnectProjectFolderController, ConnectProjectFolderController),
    GiveProjectToAgentController: Object.assign(GiveProjectToAgentController, GiveProjectToAgentController),
    TakeProjectFromAgentController: Object.assign(TakeProjectFromAgentController, TakeProjectFromAgentController),
    RemoveProjectController: Object.assign(RemoveProjectController, RemoveProjectController),
    ReattachProjectFolderController: Object.assign(ReattachProjectFolderController, ReattachProjectFolderController),
    RemoveProjectWorktreeController: Object.assign(RemoveProjectWorktreeController, RemoveProjectWorktreeController),
    FolderReportScriptController: Object.assign(FolderReportScriptController, FolderReportScriptController),
    RecordProjectExportPathController: Object.assign(RecordProjectExportPathController, RecordProjectExportPathController),
    FolderReportStatusController: Object.assign(FolderReportStatusController, FolderReportStatusController),
}

export default Connections