import DocumentsController from './DocumentsController'
import CreateDocumentPageController from './CreateDocumentPageController'
import CreateReportPageController from './CreateReportPageController'
import OpenDocumentPageController from './OpenDocumentPageController'
import SaveDraftPageController from './SaveDraftPageController'
import CloseDraftPageController from './CloseDraftPageController'
import SettleDocumentPageController from './SettleDocumentPageController'
import RecoverDocumentPageController from './RecoverDocumentPageController'
import AskDocumentFeedbackPageController from './AskDocumentFeedbackPageController'
import SettleReportPageController from './SettleReportPageController'

const Controllers = {
    DocumentsController: Object.assign(DocumentsController, DocumentsController),
    CreateDocumentPageController: Object.assign(CreateDocumentPageController, CreateDocumentPageController),
    CreateReportPageController: Object.assign(CreateReportPageController, CreateReportPageController),
    OpenDocumentPageController: Object.assign(OpenDocumentPageController, OpenDocumentPageController),
    SaveDraftPageController: Object.assign(SaveDraftPageController, SaveDraftPageController),
    CloseDraftPageController: Object.assign(CloseDraftPageController, CloseDraftPageController),
    SettleDocumentPageController: Object.assign(SettleDocumentPageController, SettleDocumentPageController),
    RecoverDocumentPageController: Object.assign(RecoverDocumentPageController, RecoverDocumentPageController),
    AskDocumentFeedbackPageController: Object.assign(AskDocumentFeedbackPageController, AskDocumentFeedbackPageController),
    SettleReportPageController: Object.assign(SettleReportPageController, SettleReportPageController),
}

export default Controllers