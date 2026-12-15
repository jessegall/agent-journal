import StartAccountLoginController from './StartAccountLoginController'
import SubmitAccountLoginCodeController from './SubmitAccountLoginCodeController'
import CancelAccountLoginController from './CancelAccountLoginController'

const Accounts = {
    StartAccountLoginController: Object.assign(StartAccountLoginController, StartAccountLoginController),
    SubmitAccountLoginCodeController: Object.assign(SubmitAccountLoginCodeController, SubmitAccountLoginCodeController),
    CancelAccountLoginController: Object.assign(CancelAccountLoginController, CancelAccountLoginController),
}

export default Accounts