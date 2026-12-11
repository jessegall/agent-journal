import Chat from './Chat'
import Tasks from './Tasks'
import Rules from './Rules'
import Notifications from './Notifications'
import Projects from './Projects'
import Integrations from './Integrations'
import Scripts from './Scripts'
import Terminals from './Terminals'

const Domain = {
    Chat: Object.assign(Chat, Chat),
    Tasks: Object.assign(Tasks, Tasks),
    Rules: Object.assign(Rules, Rules),
    Notifications: Object.assign(Notifications, Notifications),
    Projects: Object.assign(Projects, Projects),
    Integrations: Object.assign(Integrations, Integrations),
    Scripts: Object.assign(Scripts, Scripts),
    Terminals: Object.assign(Terminals, Terminals),
}

export default Domain