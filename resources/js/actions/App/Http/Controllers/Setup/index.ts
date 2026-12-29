import OpenSetupController from './OpenSetupController'
import SaveSetupCodeController from './SaveSetupCodeController'
import SaveSetupNameController from './SaveSetupNameController'
import SaveSetupEmailController from './SaveSetupEmailController'
import CreateFirstUserController from './CreateFirstUserController'
import EnableTwoStepController from './EnableTwoStepController'
import ConfirmTwoStepController from './ConfirmTwoStepController'
import RecordSetupProgressController from './RecordSetupProgressController'
import CompleteSetupController from './CompleteSetupController'

const Setup = {
    OpenSetupController: Object.assign(OpenSetupController, OpenSetupController),
    SaveSetupCodeController: Object.assign(SaveSetupCodeController, SaveSetupCodeController),
    SaveSetupNameController: Object.assign(SaveSetupNameController, SaveSetupNameController),
    SaveSetupEmailController: Object.assign(SaveSetupEmailController, SaveSetupEmailController),
    CreateFirstUserController: Object.assign(CreateFirstUserController, CreateFirstUserController),
    EnableTwoStepController: Object.assign(EnableTwoStepController, EnableTwoStepController),
    ConfirmTwoStepController: Object.assign(ConfirmTwoStepController, ConfirmTwoStepController),
    RecordSetupProgressController: Object.assign(RecordSetupProgressController, RecordSetupProgressController),
    CompleteSetupController: Object.assign(CompleteSetupController, CompleteSetupController),
}

export default Setup