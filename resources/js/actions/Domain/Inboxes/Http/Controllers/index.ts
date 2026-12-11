import UpdateInboxController from './UpdateInboxController'
import DeleteInboxController from './DeleteInboxController'
import CreateMessageController from './CreateMessageController'

const Controllers = {
    UpdateInboxController: Object.assign(UpdateInboxController, UpdateInboxController),
    DeleteInboxController: Object.assign(DeleteInboxController, DeleteInboxController),
    CreateMessageController: Object.assign(CreateMessageController, CreateMessageController),
}

export default Controllers