import ChangeProblemController from './ChangeProblemController'
import RequestProblemHelpController from './RequestProblemHelpController'
import RecordBrowserErrorController from './RecordBrowserErrorController'

const Controllers = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    RequestProblemHelpController: Object.assign(RequestProblemHelpController, RequestProblemHelpController),
    RecordBrowserErrorController: Object.assign(RecordBrowserErrorController, RecordBrowserErrorController),
}

export default Controllers