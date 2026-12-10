import Chat from './Chat'
import Tasks from './Tasks'
import Rules from './Rules'
import Projects from './Projects'
import Integrations from './Integrations'

const Domain = {
    Chat: Object.assign(Chat, Chat),
    Tasks: Object.assign(Tasks, Tasks),
    Rules: Object.assign(Rules, Rules),
    Projects: Object.assign(Projects, Projects),
    Integrations: Object.assign(Integrations, Integrations),
}

export default Domain