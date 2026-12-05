import SetupsController from './SetupsController'
import ShowSetupController from './ShowSetupController'
import ChooseSetupActionController from './ChooseSetupActionController'
import IssueSetupCommandLineController from './IssueSetupCommandLineController'
import ConfirmSetupFolderController from './ConfirmSetupFolderController'
import ChooseSetupFolderController from './ChooseSetupFolderController'
import ChooseSetupRepositoryController from './ChooseSetupRepositoryController'
import OpenSetupController from './OpenSetupController'
import DismissSetupController from './DismissSetupController'
import RestartSetupController from './RestartSetupController'
import CompleteSetupController from './CompleteSetupController'

const Setups = {
    SetupsController: Object.assign(SetupsController, SetupsController),
    ShowSetupController: Object.assign(ShowSetupController, ShowSetupController),
    ChooseSetupActionController: Object.assign(ChooseSetupActionController, ChooseSetupActionController),
    IssueSetupCommandLineController: Object.assign(IssueSetupCommandLineController, IssueSetupCommandLineController),
    ConfirmSetupFolderController: Object.assign(ConfirmSetupFolderController, ConfirmSetupFolderController),
    ChooseSetupFolderController: Object.assign(ChooseSetupFolderController, ChooseSetupFolderController),
    ChooseSetupRepositoryController: Object.assign(ChooseSetupRepositoryController, ChooseSetupRepositoryController),
    OpenSetupController: Object.assign(OpenSetupController, OpenSetupController),
    DismissSetupController: Object.assign(DismissSetupController, DismissSetupController),
    RestartSetupController: Object.assign(RestartSetupController, RestartSetupController),
    CompleteSetupController: Object.assign(CompleteSetupController, CompleteSetupController),
}

export default Setups