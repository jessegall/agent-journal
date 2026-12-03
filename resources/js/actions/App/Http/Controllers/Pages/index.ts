import ShellRequestsController from './ShellRequestsController'
import ProcessRunsController from './ProcessRunsController'
import CheckDraftPageController from './CheckDraftPageController'
import SaveDraftPageController from './SaveDraftPageController'

const Pages = {
    ShellRequestsController: Object.assign(ShellRequestsController, ShellRequestsController),
    ProcessRunsController: Object.assign(ProcessRunsController, ProcessRunsController),
    CheckDraftPageController: Object.assign(CheckDraftPageController, CheckDraftPageController),
    SaveDraftPageController: Object.assign(SaveDraftPageController, SaveDraftPageController),
}

export default Pages