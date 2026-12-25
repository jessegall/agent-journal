import Routing from './Routing'
import Foundation from './Foundation'
import Broadcasting from './Broadcasting'

const Illuminate = {
    Routing: Object.assign(Routing, Routing),
    Foundation: Object.assign(Foundation, Foundation),
    Broadcasting: Object.assign(Broadcasting, Broadcasting),
}

export default Illuminate