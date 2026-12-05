import ChangeProblemController from './ChangeProblemController'
import RequestAboutProblemController from './RequestAboutProblemController'

const Problems = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    RequestAboutProblemController: Object.assign(RequestAboutProblemController, RequestAboutProblemController),
}

export default Problems