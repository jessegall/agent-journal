import Chat from './Chat'
import Tasks from './Tasks'
import Rules from './Rules'
import Notifications from './Notifications'
import Projects from './Projects'
import Integrations from './Integrations'
import Skills from './Skills'
import Profiles from './Profiles'
import Documents from './Documents'
import Memory from './Memory'
import Scripts from './Scripts'
import Terminals from './Terminals'
import Autofill from './Autofill'

const Domain = {
    Chat: Object.assign(Chat, Chat),
    Tasks: Object.assign(Tasks, Tasks),
    Rules: Object.assign(Rules, Rules),
    Notifications: Object.assign(Notifications, Notifications),
    Projects: Object.assign(Projects, Projects),
    Integrations: Object.assign(Integrations, Integrations),
    Skills: Object.assign(Skills, Skills),
    Profiles: Object.assign(Profiles, Profiles),
    Documents: Object.assign(Documents, Documents),
    Memory: Object.assign(Memory, Memory),
    Scripts: Object.assign(Scripts, Scripts),
    Terminals: Object.assign(Terminals, Terminals),
    Autofill: Object.assign(Autofill, Autofill),
}

export default Domain