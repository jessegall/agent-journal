import StartAccountLoginController from './StartAccountLoginController'
import SubmitAccountLoginCodeController from './SubmitAccountLoginCodeController'
import CancelAccountLoginController from './CancelAccountLoginController'
import UpdateAccountController from './UpdateAccountController'
import ShareAccountController from './ShareAccountController'
import DeleteAccountController from './DeleteAccountController'

const Accounts = {
    StartAccountLoginController: Object.assign(StartAccountLoginController, StartAccountLoginController),
    SubmitAccountLoginCodeController: Object.assign(SubmitAccountLoginCodeController, SubmitAccountLoginCodeController),
    CancelAccountLoginController: Object.assign(CancelAccountLoginController, CancelAccountLoginController),
    UpdateAccountController: Object.assign(UpdateAccountController, UpdateAccountController),
    ShareAccountController: Object.assign(ShareAccountController, ShareAccountController),
    DeleteAccountController: Object.assign(DeleteAccountController, DeleteAccountController),
}

export default Accounts