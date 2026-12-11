import CreateTaskController from './CreateTaskController'
import UpdateTaskStatusController from './UpdateTaskStatusController'

const Controllers = {
    CreateTaskController: Object.assign(CreateTaskController, CreateTaskController),
    UpdateTaskStatusController: Object.assign(UpdateTaskStatusController, UpdateTaskStatusController),
}

export default Controllers