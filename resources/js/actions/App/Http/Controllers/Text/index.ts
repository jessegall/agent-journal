import TextVersionController from './TextVersionController'
import TextSectionsController from './TextSectionsController'
import ReadTextController from './ReadTextController'

const Text = {
    TextVersionController: Object.assign(TextVersionController, TextVersionController),
    TextSectionsController: Object.assign(TextSectionsController, TextSectionsController),
    ReadTextController: Object.assign(ReadTextController, ReadTextController),
}

export default Text