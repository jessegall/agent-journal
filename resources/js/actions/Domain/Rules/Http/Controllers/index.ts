import CreateRuleController from './CreateRuleController'
import UpdateRuleStatusController from './UpdateRuleStatusController'
import DeleteRuleController from './DeleteRuleController'

const Controllers = {
    CreateRuleController: Object.assign(CreateRuleController, CreateRuleController),
    UpdateRuleStatusController: Object.assign(UpdateRuleStatusController, UpdateRuleStatusController),
    DeleteRuleController: Object.assign(DeleteRuleController, DeleteRuleController),
}

export default Controllers