import Agents from './Agents'
import Inboxes from './Inboxes'
import Chat from './Chat'
import Tasks from './Tasks'
import Plans from './Plans'
import Rules from './Rules'
import Notifications from './Notifications'
import Projects from './Projects'
import Comments from './Comments'
import Reminders from './Reminders'
import Skills from './Skills'
import Profiles from './Profiles'
import Documents from './Documents'
import Questions from './Questions'
import Memory from './Memory'
import Scripts from './Scripts'

const Domain = {
    Agents: Object.assign(Agents, Agents),
    Inboxes: Object.assign(Inboxes, Inboxes),
    Chat: Object.assign(Chat, Chat),
    Tasks: Object.assign(Tasks, Tasks),
    Plans: Object.assign(Plans, Plans),
    Rules: Object.assign(Rules, Rules),
    Notifications: Object.assign(Notifications, Notifications),
    Projects: Object.assign(Projects, Projects),
    Comments: Object.assign(Comments, Comments),
    Reminders: Object.assign(Reminders, Reminders),
    Skills: Object.assign(Skills, Skills),
    Profiles: Object.assign(Profiles, Profiles),
    Documents: Object.assign(Documents, Documents),
    Questions: Object.assign(Questions, Questions),
    Memory: Object.assign(Memory, Memory),
    Scripts: Object.assign(Scripts, Scripts),
}

export default Domain