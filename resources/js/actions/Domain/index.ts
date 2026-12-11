import Chat from './Chat'
import Tasks from './Tasks'
import Rules from './Rules'
import Projects from './Projects'
import Integrations from './Integrations'
import Terminals from './Terminals'

const Domain = {
    Chat: Object.assign(Chat, Chat),
    Tasks: Object.assign(Tasks, Tasks),
    Rules: Object.assign(Rules, Rules),
    Projects: Object.assign(Projects, Projects),
    Integrations: Object.assign(Integrations, Integrations),
    Terminals: Object.assign(Terminals, Terminals),
}

export default Domain