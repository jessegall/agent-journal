import DownloadRecordController from './DownloadRecordController'
import ReturnToShareController from './ReturnToShareController'
import OpenShareRecordController from './OpenShareRecordController'
import PreviewShareController from './PreviewShareController'
import IssueShareController from './IssueShareController'
import ShowShareController from './ShowShareController'
import UpdateShareController from './UpdateShareController'
import EndShareController from './EndShareController'

const Records = {
    DownloadRecordController: Object.assign(DownloadRecordController, DownloadRecordController),
    ReturnToShareController: Object.assign(ReturnToShareController, ReturnToShareController),
    OpenShareRecordController: Object.assign(OpenShareRecordController, OpenShareRecordController),
    PreviewShareController: Object.assign(PreviewShareController, PreviewShareController),
    IssueShareController: Object.assign(IssueShareController, IssueShareController),
    ShowShareController: Object.assign(ShowShareController, ShowShareController),
    UpdateShareController: Object.assign(UpdateShareController, UpdateShareController),
    EndShareController: Object.assign(EndShareController, EndShareController),
}

export default Records