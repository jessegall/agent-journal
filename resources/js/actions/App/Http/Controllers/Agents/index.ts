import RetireAgentController from './RetireAgentController'
import AgentsController from './AgentsController'
import DeleteAgentController from './DeleteAgentController'
import RenameAgentController from './RenameAgentController'
import StopAgentController from './StopAgentController'
import RetryProviderSessionController from './RetryProviderSessionController'
import StartNewProviderSessionController from './StartNewProviderSessionController'
import ChangeAgentModelController from './ChangeAgentModelController'
import ChangeAgentEffortController from './ChangeAgentEffortController'
import SwitchAgentController from './SwitchAgentController'
import ChooseNextSessionOptionsController from './ChooseNextSessionOptionsController'
import ReleaseStopHoldController from './ReleaseStopHoldController'

const Agents = {
    RetireAgentController: Object.assign(RetireAgentController, RetireAgentController),
    AgentsController: Object.assign(AgentsController, AgentsController),
    DeleteAgentController: Object.assign(DeleteAgentController, DeleteAgentController),
    RenameAgentController: Object.assign(RenameAgentController, RenameAgentController),
    StopAgentController: Object.assign(StopAgentController, StopAgentController),
    RetryProviderSessionController: Object.assign(RetryProviderSessionController, RetryProviderSessionController),
    StartNewProviderSessionController: Object.assign(StartNewProviderSessionController, StartNewProviderSessionController),
    ChangeAgentModelController: Object.assign(ChangeAgentModelController, ChangeAgentModelController),
    ChangeAgentEffortController: Object.assign(ChangeAgentEffortController, ChangeAgentEffortController),
    SwitchAgentController: Object.assign(SwitchAgentController, SwitchAgentController),
    ChooseNextSessionOptionsController: Object.assign(ChooseNextSessionOptionsController, ChooseNextSessionOptionsController),
    ReleaseStopHoldController: Object.assign(ReleaseStopHoldController, ReleaseStopHoldController),
}

export default Agents