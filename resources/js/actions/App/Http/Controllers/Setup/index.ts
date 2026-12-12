import SaveSetupNameController from './SaveSetupNameController'
import SaveSetupEmailController from './SaveSetupEmailController'
import CreateFirstUserController from './CreateFirstUserController'
import EnableTwoStepController from './EnableTwoStepController'
import ConfirmTwoStepController from './ConfirmTwoStepController'
import RecordSetupProgressController from './RecordSetupProgressController'
import CreateAccountController from './CreateAccountController'

const Setup = {
    SaveSetupNameController: Object.assign(SaveSetupNameController, SaveSetupNameController),
    SaveSetupEmailController: Object.assign(SaveSetupEmailController, SaveSetupEmailController),
    CreateFirstUserController: Object.assign(CreateFirstUserController, CreateFirstUserController),
    EnableTwoStepController: Object.assign(EnableTwoStepController, EnableTwoStepController),
    ConfirmTwoStepController: Object.assign(ConfirmTwoStepController, ConfirmTwoStepController),
    RecordSetupProgressController: Object.assign(RecordSetupProgressController, RecordSetupProgressController),
    CreateAccountController: Object.assign(CreateAccountController, CreateAccountController),
}

export default Setup