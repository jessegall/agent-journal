import CreateSecretController from './CreateSecretController'
import ReplaceSecretController from './ReplaceSecretController'
import OpenSecretController from './OpenSecretController'

const Controllers = {
    CreateSecretController: Object.assign(CreateSecretController, CreateSecretController),
    ReplaceSecretController: Object.assign(ReplaceSecretController, ReplaceSecretController),
    OpenSecretController: Object.assign(OpenSecretController, OpenSecretController),
}

export default Controllers