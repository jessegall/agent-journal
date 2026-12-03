import RetireAgentController from './RetireAgentController'
import StopAgentController from './StopAgentController'
import ChangeAgentModelController from './ChangeAgentModelController'
import ChangeAgentEffortController from './ChangeAgentEffortController'
import SwitchAgentController from './SwitchAgentController'

const Agents = {
    RetireAgentController: Object.assign(RetireAgentController, RetireAgentController),
    StopAgentController: Object.assign(StopAgentController, StopAgentController),
    ChangeAgentModelController: Object.assign(ChangeAgentModelController, ChangeAgentModelController),
    ChangeAgentEffortController: Object.assign(ChangeAgentEffortController, ChangeAgentEffortController),
    SwitchAgentController: Object.assign(SwitchAgentController, SwitchAgentController),
}

export default Agents