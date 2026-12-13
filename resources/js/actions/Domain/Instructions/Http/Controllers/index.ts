import UploadUserInstructionsController from './UploadUserInstructionsController'
import DownloadUserInstructionController from './DownloadUserInstructionController'

const Controllers = {
    UploadUserInstructionsController: Object.assign(UploadUserInstructionsController, UploadUserInstructionsController),
    DownloadUserInstructionController: Object.assign(DownloadUserInstructionController, DownloadUserInstructionController),
}

export default Controllers