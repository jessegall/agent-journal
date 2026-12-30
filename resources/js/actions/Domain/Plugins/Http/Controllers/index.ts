import StagePluginReleaseController from './StagePluginReleaseController'
import ApprovePluginReleaseController from './ApprovePluginReleaseController'
import UpdateProjectPluginSettingsController from './UpdateProjectPluginSettingsController'
import UpdateProjectPluginController from './UpdateProjectPluginController'
import StartPluginCheckController from './StartPluginCheckController'
import RefreshDashboardController from './RefreshDashboardController'
import RetryPluginCheckController from './RetryPluginCheckController'
import GiveFindingsController from './GiveFindingsController'
import ReceiveFolderFilesController from './ReceiveFolderFilesController'
import ReceiveCopyFilesController from './ReceiveCopyFilesController'

const Controllers = {
    StagePluginReleaseController: Object.assign(StagePluginReleaseController, StagePluginReleaseController),
    ApprovePluginReleaseController: Object.assign(ApprovePluginReleaseController, ApprovePluginReleaseController),
    UpdateProjectPluginSettingsController: Object.assign(UpdateProjectPluginSettingsController, UpdateProjectPluginSettingsController),
    UpdateProjectPluginController: Object.assign(UpdateProjectPluginController, UpdateProjectPluginController),
    StartPluginCheckController: Object.assign(StartPluginCheckController, StartPluginCheckController),
    RefreshDashboardController: Object.assign(RefreshDashboardController, RefreshDashboardController),
    RetryPluginCheckController: Object.assign(RetryPluginCheckController, RetryPluginCheckController),
    GiveFindingsController: Object.assign(GiveFindingsController, GiveFindingsController),
    ReceiveFolderFilesController: Object.assign(ReceiveFolderFilesController, ReceiveFolderFilesController),
    ReceiveCopyFilesController: Object.assign(ReceiveCopyFilesController, ReceiveCopyFilesController),
}

export default Controllers