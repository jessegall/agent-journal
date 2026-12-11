import UpdateNotificationStatusController from './UpdateNotificationStatusController'
import UpdateUnreadNotificationsController from './UpdateUnreadNotificationsController'

const Controllers = {
    UpdateNotificationStatusController: Object.assign(UpdateNotificationStatusController, UpdateNotificationStatusController),
    UpdateUnreadNotificationsController: Object.assign(UpdateUnreadNotificationsController, UpdateUnreadNotificationsController),
}

export default Controllers