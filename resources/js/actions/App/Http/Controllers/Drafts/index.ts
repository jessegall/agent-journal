import DraftQuestionsController from './DraftQuestionsController'
import DraftPreviewController from './DraftPreviewController'

const Drafts = {
    DraftQuestionsController: Object.assign(DraftQuestionsController, DraftQuestionsController),
    DraftPreviewController: Object.assign(DraftPreviewController, DraftPreviewController),
}

export default Drafts