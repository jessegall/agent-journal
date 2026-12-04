import SetupsController from './SetupsController'
import ShowSetupController from './ShowSetupController'
import ChooseSetupActionController from './ChooseSetupActionController'
import OpenSetupController from './OpenSetupController'
import DismissSetupController from './DismissSetupController'
import RestartSetupController from './RestartSetupController'
import CompleteSetupController from './CompleteSetupController'

const Setups = {
    SetupsController: Object.assign(SetupsController, SetupsController),
    ShowSetupController: Object.assign(ShowSetupController, ShowSetupController),
    ChooseSetupActionController: Object.assign(ChooseSetupActionController, ChooseSetupActionController),
    OpenSetupController: Object.assign(OpenSetupController, OpenSetupController),
    DismissSetupController: Object.assign(DismissSetupController, DismissSetupController),
    RestartSetupController: Object.assign(RestartSetupController, RestartSetupController),
    CompleteSetupController: Object.assign(CompleteSetupController, CompleteSetupController),
}

export default Setups