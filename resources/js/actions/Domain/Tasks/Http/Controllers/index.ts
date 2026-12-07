import TasksController from './TasksController'
import CreateTaskPageController from './CreateTaskPageController'
import StartTaskPageController from './StartTaskPageController'
import BlockTaskPageController from './BlockTaskPageController'
import CancelTaskPageController from './CancelTaskPageController'
import FinishTaskPageController from './FinishTaskPageController'
import AddTaskDependencyPageController from './AddTaskDependencyPageController'
import RemoveTaskDependencyPageController from './RemoveTaskDependencyPageController'
import SkipTaskDependencyPageController from './SkipTaskDependencyPageController'
import AgentTasksController from './AgentTasksController'

const Controllers = {
    TasksController: Object.assign(TasksController, TasksController),
    CreateTaskPageController: Object.assign(CreateTaskPageController, CreateTaskPageController),
    StartTaskPageController: Object.assign(StartTaskPageController, StartTaskPageController),
    BlockTaskPageController: Object.assign(BlockTaskPageController, BlockTaskPageController),
    CancelTaskPageController: Object.assign(CancelTaskPageController, CancelTaskPageController),
    FinishTaskPageController: Object.assign(FinishTaskPageController, FinishTaskPageController),
    AddTaskDependencyPageController: Object.assign(AddTaskDependencyPageController, AddTaskDependencyPageController),
    RemoveTaskDependencyPageController: Object.assign(RemoveTaskDependencyPageController, RemoveTaskDependencyPageController),
    SkipTaskDependencyPageController: Object.assign(SkipTaskDependencyPageController, SkipTaskDependencyPageController),
    AgentTasksController: Object.assign(AgentTasksController, AgentTasksController),
}

export default Controllers