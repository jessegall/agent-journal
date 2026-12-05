import Comments from './Comments'
import Tasks from './Tasks'
import Plans from './Plans'
import Documents from './Documents'
import Chat from './Chat'
import Rules from './Rules'
import Sequences from './Sequences'
import Reminders from './Reminders'
import Integrations from './Integrations'
import Problems from './Problems'

const Domain = {
    Comments: Object.assign(Comments, Comments),
    Tasks: Object.assign(Tasks, Tasks),
    Plans: Object.assign(Plans, Plans),
    Documents: Object.assign(Documents, Documents),
    Chat: Object.assign(Chat, Chat),
    Rules: Object.assign(Rules, Rules),
    Sequences: Object.assign(Sequences, Sequences),
    Reminders: Object.assign(Reminders, Reminders),
    Integrations: Object.assign(Integrations, Integrations),
    Problems: Object.assign(Problems, Problems),
}

export default Domain