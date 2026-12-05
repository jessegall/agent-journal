import ChangeProblemController from './ChangeProblemController'
import RequestProblemHelpController from './RequestProblemHelpController'

const Problems = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    RequestProblemHelpController: Object.assign(RequestProblemHelpController, RequestProblemHelpController),
}

export default Problems