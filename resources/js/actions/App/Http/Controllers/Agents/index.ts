import RetireAgentController from './RetireAgentController'
import AgentsController from './AgentsController'
import DeleteAgentController from './DeleteAgentController'
import RenameAgentController from './RenameAgentController'
import StopAgentController from './StopAgentController'
import ChangeAgentModelController from './ChangeAgentModelController'
import ChangeAgentEffortController from './ChangeAgentEffortController'
import SwitchAgentController from './SwitchAgentController'

const Agents = {
    RetireAgentController: Object.assign(RetireAgentController, RetireAgentController),
    AgentsController: Object.assign(AgentsController, AgentsController),
    DeleteAgentController: Object.assign(DeleteAgentController, DeleteAgentController),
    RenameAgentController: Object.assign(RenameAgentController, RenameAgentController),
    StopAgentController: Object.assign(StopAgentController, StopAgentController),
    ChangeAgentModelController: Object.assign(ChangeAgentModelController, ChangeAgentModelController),
    ChangeAgentEffortController: Object.assign(ChangeAgentEffortController, ChangeAgentEffortController),
    SwitchAgentController: Object.assign(SwitchAgentController, SwitchAgentController),
}

export default Agents