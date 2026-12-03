import ChangeProblemController from './ChangeProblemController'
import AskAboutProblemController from './AskAboutProblemController'

const Problems = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    AskAboutProblemController: Object.assign(AskAboutProblemController, AskAboutProblemController),
}

export default Problems