import ChangeProblemController from './ChangeProblemController'
import RequestProblemHelpController from './RequestProblemHelpController'

const Controllers = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    RequestProblemHelpController: Object.assign(RequestProblemHelpController, RequestProblemHelpController),
}

export default Controllers