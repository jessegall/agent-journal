import CreateProfileController from './CreateProfileController'
import UpdateProfileController from './UpdateProfileController'

const Controllers = {
    CreateProfileController: Object.assign(CreateProfileController, CreateProfileController),
    UpdateProfileController: Object.assign(UpdateProfileController, UpdateProfileController),
}

export default Controllers