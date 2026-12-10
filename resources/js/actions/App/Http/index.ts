import Controllers from './Controllers'
import Pages from './Pages'

const Http = {
    Controllers: Object.assign(Controllers, Controllers),
    Pages: Object.assign(Pages, Pages),
}

export default Http