import ShowAutomationHistoryController from './ShowAutomationHistoryController'
import ShowAutomationChoicesController from './ShowAutomationChoicesController'
import ShowNextTimesController from './ShowNextTimesController'
import PreviewCheckController from './PreviewCheckController'

const Controllers = {
    ShowAutomationHistoryController: Object.assign(ShowAutomationHistoryController, ShowAutomationHistoryController),
    ShowAutomationChoicesController: Object.assign(ShowAutomationChoicesController, ShowAutomationChoicesController),
    ShowNextTimesController: Object.assign(ShowNextTimesController, ShowNextTimesController),
    PreviewCheckController: Object.assign(PreviewCheckController, PreviewCheckController),
}

export default Controllers