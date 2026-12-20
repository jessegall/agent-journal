import UpdateUnreadNotificationsController from './UpdateUnreadNotificationsController'
import UpdateNotificationController from './UpdateNotificationController'
import DeleteNotificationController from './DeleteNotificationController'

const Controllers = {
    UpdateUnreadNotificationsController: Object.assign(UpdateUnreadNotificationsController, UpdateUnreadNotificationsController),
    UpdateNotificationController: Object.assign(UpdateNotificationController, UpdateNotificationController),
    DeleteNotificationController: Object.assign(DeleteNotificationController, DeleteNotificationController),
}

export default Controllers