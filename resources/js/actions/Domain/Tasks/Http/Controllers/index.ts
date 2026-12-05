import TasksController from './TasksController'
import CreateTaskPageController from './CreateTaskPageController'
import StartTaskPageController from './StartTaskPageController'
import BlockTaskPageController from './BlockTaskPageController'
import CancelTaskPageController from './CancelTaskPageController'
import FinishTaskPageController from './FinishTaskPageController'
import AddTaskWaitPageController from './AddTaskWaitPageController'
import RemoveTaskWaitPageController from './RemoveTaskWaitPageController'
import SkipTaskWaitPageController from './SkipTaskWaitPageController'
import AgentTasksController from './AgentTasksController'

const Controllers = {
    TasksController: Object.assign(TasksController, TasksController),
    CreateTaskPageController: Object.assign(CreateTaskPageController, CreateTaskPageController),
    StartTaskPageController: Object.assign(StartTaskPageController, StartTaskPageController),
    BlockTaskPageController: Object.assign(BlockTaskPageController, BlockTaskPageController),
    CancelTaskPageController: Object.assign(CancelTaskPageController, CancelTaskPageController),
    FinishTaskPageController: Object.assign(FinishTaskPageController, FinishTaskPageController),
    AddTaskWaitPageController: Object.assign(AddTaskWaitPageController, AddTaskWaitPageController),
    RemoveTaskWaitPageController: Object.assign(RemoveTaskWaitPageController, RemoveTaskWaitPageController),
    SkipTaskWaitPageController: Object.assign(SkipTaskWaitPageController, SkipTaskWaitPageController),
    AgentTasksController: Object.assign(AgentTasksController, AgentTasksController),
}

export default Controllers