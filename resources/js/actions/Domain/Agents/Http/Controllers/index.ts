import UpdateAgentController from './UpdateAgentController'
import DeleteAgentController from './DeleteAgentController'

const Controllers = {
    UpdateAgentController: Object.assign(UpdateAgentController, UpdateAgentController),
    DeleteAgentController: Object.assign(DeleteAgentController, DeleteAgentController),
}

export default Controllers