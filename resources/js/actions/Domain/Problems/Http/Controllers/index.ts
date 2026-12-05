import ChangeProblemController from './ChangeProblemController'
import RequestProblemHelpController from './RequestProblemHelpController'
import RecordBrowserErrorsController from './RecordBrowserErrorsController'

const Controllers = {
    ChangeProblemController: Object.assign(ChangeProblemController, ChangeProblemController),
    RequestProblemHelpController: Object.assign(RequestProblemHelpController, RequestProblemHelpController),
    RecordBrowserErrorsController: Object.assign(RecordBrowserErrorsController, RecordBrowserErrorsController),
}

export default Controllers