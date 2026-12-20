import AddTextFileController from './AddTextFileController'
import ShowTextFileController from './ShowTextFileController'

const Texts = {
    AddTextFileController: Object.assign(AddTextFileController, AddTextFileController),
    ShowTextFileController: Object.assign(ShowTextFileController, ShowTextFileController),
}

export default Texts