import TakeBundleWorkController from './TakeBundleWorkController'
import ReadBundlePartController from './ReadBundlePartController'
import UploadBundlePartController from './UploadBundlePartController'
import FinishBundleUploadController from './FinishBundleUploadController'
import PublishProjectBundleController from './PublishProjectBundleController'
import StartProjectDockerController from './StartProjectDockerController'
import FinishProjectSetupController from './FinishProjectSetupController'
import OpenProjectChatController from './OpenProjectChatController'
import StartLocalProjectSetupController from './StartLocalProjectSetupController'
import CancelLocalProjectSetupController from './CancelLocalProjectSetupController'
import CreateNewProjectController from './CreateNewProjectController'
import CreateProjectLinkController from './CreateProjectLinkController'
import AddAgentProjectController from './AddAgentProjectController'
import SwitchProjectCheckoutController from './SwitchProjectCheckoutController'
import LinkProjectFolderController from './LinkProjectFolderController'
import CreateProjectTransferController from './CreateProjectTransferController'
import ShowProjectTransferController from './ShowProjectTransferController'
import ApplyProjectTransferController from './ApplyProjectTransferController'
import ShowProjectTransferFilesController from './ShowProjectTransferFilesController'
import CompleteProjectTransferController from './CompleteProjectTransferController'
import AllowFolderAgentsController from './AllowFolderAgentsController'
import StopFolderAgentsController from './StopFolderAgentsController'
import TakeFolderFilesKeyController from './TakeFolderFilesKeyController'
import TakeFolderWorkController from './TakeFolderWorkController'
import KeepFolderWorkOutputController from './KeepFolderWorkOutputController'
import EndFolderWorkController from './EndFolderWorkController'

const Controllers = {
    TakeBundleWorkController: Object.assign(TakeBundleWorkController, TakeBundleWorkController),
    ReadBundlePartController: Object.assign(ReadBundlePartController, ReadBundlePartController),
    UploadBundlePartController: Object.assign(UploadBundlePartController, UploadBundlePartController),
    FinishBundleUploadController: Object.assign(FinishBundleUploadController, FinishBundleUploadController),
    PublishProjectBundleController: Object.assign(PublishProjectBundleController, PublishProjectBundleController),
    StartProjectDockerController: Object.assign(StartProjectDockerController, StartProjectDockerController),
    FinishProjectSetupController: Object.assign(FinishProjectSetupController, FinishProjectSetupController),
    OpenProjectChatController: Object.assign(OpenProjectChatController, OpenProjectChatController),
    StartLocalProjectSetupController: Object.assign(StartLocalProjectSetupController, StartLocalProjectSetupController),
    CancelLocalProjectSetupController: Object.assign(CancelLocalProjectSetupController, CancelLocalProjectSetupController),
    CreateNewProjectController: Object.assign(CreateNewProjectController, CreateNewProjectController),
    CreateProjectLinkController: Object.assign(CreateProjectLinkController, CreateProjectLinkController),
    AddAgentProjectController: Object.assign(AddAgentProjectController, AddAgentProjectController),
    SwitchProjectCheckoutController: Object.assign(SwitchProjectCheckoutController, SwitchProjectCheckoutController),
    LinkProjectFolderController: Object.assign(LinkProjectFolderController, LinkProjectFolderController),
    CreateProjectTransferController: Object.assign(CreateProjectTransferController, CreateProjectTransferController),
    ShowProjectTransferController: Object.assign(ShowProjectTransferController, ShowProjectTransferController),
    ApplyProjectTransferController: Object.assign(ApplyProjectTransferController, ApplyProjectTransferController),
    ShowProjectTransferFilesController: Object.assign(ShowProjectTransferFilesController, ShowProjectTransferFilesController),
    CompleteProjectTransferController: Object.assign(CompleteProjectTransferController, CompleteProjectTransferController),
    AllowFolderAgentsController: Object.assign(AllowFolderAgentsController, AllowFolderAgentsController),
    StopFolderAgentsController: Object.assign(StopFolderAgentsController, StopFolderAgentsController),
    TakeFolderFilesKeyController: Object.assign(TakeFolderFilesKeyController, TakeFolderFilesKeyController),
    TakeFolderWorkController: Object.assign(TakeFolderWorkController, TakeFolderWorkController),
    KeepFolderWorkOutputController: Object.assign(KeepFolderWorkOutputController, KeepFolderWorkOutputController),
    EndFolderWorkController: Object.assign(EndFolderWorkController, EndFolderWorkController),
}

export default Controllers