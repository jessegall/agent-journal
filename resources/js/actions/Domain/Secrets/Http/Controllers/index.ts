import CreateSecretController from './CreateSecretController'
import ReplaceSecretController from './ReplaceSecretController'

const Controllers = {
    CreateSecretController: Object.assign(CreateSecretController, CreateSecretController),
    ReplaceSecretController: Object.assign(ReplaceSecretController, ReplaceSecretController),
}

export default Controllers