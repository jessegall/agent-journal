import FetchUploadController from './FetchUploadController'
import SendUploadController from './SendUploadController'

const Controllers = {
    FetchUploadController: Object.assign(FetchUploadController, FetchUploadController),
    SendUploadController: Object.assign(SendUploadController, SendUploadController),
}

export default Controllers