import SendMessageController from './SendMessageController'
import MarkNotificationReadController from './MarkNotificationReadController'
import MarkAllNotificationsReadController from './MarkAllNotificationsReadController'
import MarkTargetNotificationReadController from './MarkTargetNotificationReadController'

const Communication = {
    SendMessageController: Object.assign(SendMessageController, SendMessageController),
    MarkNotificationReadController: Object.assign(MarkNotificationReadController, MarkNotificationReadController),
    MarkAllNotificationsReadController: Object.assign(MarkAllNotificationsReadController, MarkAllNotificationsReadController),
    MarkTargetNotificationReadController: Object.assign(MarkTargetNotificationReadController, MarkTargetNotificationReadController),
}

export default Communication