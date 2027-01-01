import ShowAutomationHistoryController from './ShowAutomationHistoryController'
import ShowAutomationChoicesController from './ShowAutomationChoicesController'
import AskForAutomationController from './AskForAutomationController'
import ShowNextTimesController from './ShowNextTimesController'
import ShowTriggerPluralsController from './ShowTriggerPluralsController'
import ReadSentenceController from './ReadSentenceController'
import PreviewCheckController from './PreviewCheckController'

const Controllers = {
    ShowAutomationHistoryController: Object.assign(ShowAutomationHistoryController, ShowAutomationHistoryController),
    ShowAutomationChoicesController: Object.assign(ShowAutomationChoicesController, ShowAutomationChoicesController),
    AskForAutomationController: Object.assign(AskForAutomationController, AskForAutomationController),
    ShowNextTimesController: Object.assign(ShowNextTimesController, ShowNextTimesController),
    ShowTriggerPluralsController: Object.assign(ShowTriggerPluralsController, ShowTriggerPluralsController),
    ReadSentenceController: Object.assign(ReadSentenceController, ReadSentenceController),
    PreviewCheckController: Object.assign(PreviewCheckController, PreviewCheckController),
}

export default Controllers