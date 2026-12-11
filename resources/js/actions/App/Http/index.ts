import Controllers from './Controllers'
import Responses from './Responses'

const Http = {
    Controllers: Object.assign(Controllers, Controllers),
    Responses: Object.assign(Responses, Responses),
}

export default Http