import SetupPageController from './SetupPageController'
import CreateFirstUserController from './CreateFirstUserController'
import CreateAccountController from './CreateAccountController'

const Setup = {
    SetupPageController: Object.assign(SetupPageController, SetupPageController),
    CreateFirstUserController: Object.assign(CreateFirstUserController, CreateFirstUserController),
    CreateAccountController: Object.assign(CreateAccountController, CreateAccountController),
}

export default Setup