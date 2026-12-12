import SaveSetupNameController from './SaveSetupNameController'
import SaveSetupEmailController from './SaveSetupEmailController'
import CreateFirstUserController from './CreateFirstUserController'
import CreateAccountController from './CreateAccountController'

const Setup = {
    SaveSetupNameController: Object.assign(SaveSetupNameController, SaveSetupNameController),
    SaveSetupEmailController: Object.assign(SaveSetupEmailController, SaveSetupEmailController),
    CreateFirstUserController: Object.assign(CreateFirstUserController, CreateFirstUserController),
    CreateAccountController: Object.assign(CreateAccountController, CreateAccountController),
}

export default Setup