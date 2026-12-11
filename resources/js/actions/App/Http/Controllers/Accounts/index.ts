import StartAccountLoginController from './StartAccountLoginController'
import SubmitAccountLoginCodeController from './SubmitAccountLoginCodeController'

const Accounts = {
    StartAccountLoginController: Object.assign(StartAccountLoginController, StartAccountLoginController),
    SubmitAccountLoginCodeController: Object.assign(SubmitAccountLoginCodeController, SubmitAccountLoginCodeController),
}

export default Accounts