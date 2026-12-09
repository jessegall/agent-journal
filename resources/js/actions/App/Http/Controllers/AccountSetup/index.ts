import ShowAccountWelcomeController from './ShowAccountWelcomeController'
import ShowAccountNameController from './ShowAccountNameController'
import SaveAccountNameController from './SaveAccountNameController'
import ShowAccountEmailController from './ShowAccountEmailController'
import SaveAccountEmailController from './SaveAccountEmailController'
import ShowAccountPasswordController from './ShowAccountPasswordController'
import CreateFirstAccountController from './CreateFirstAccountController'
import ShowAccountTwoStepController from './ShowAccountTwoStepController'
import ShowAccountScanController from './ShowAccountScanController'
import ShowAccountBackupCodesController from './ShowAccountBackupCodesController'
import ShowAccountDoneController from './ShowAccountDoneController'

const AccountSetup = {
    ShowAccountWelcomeController: Object.assign(ShowAccountWelcomeController, ShowAccountWelcomeController),
    ShowAccountNameController: Object.assign(ShowAccountNameController, ShowAccountNameController),
    SaveAccountNameController: Object.assign(SaveAccountNameController, SaveAccountNameController),
    ShowAccountEmailController: Object.assign(ShowAccountEmailController, ShowAccountEmailController),
    SaveAccountEmailController: Object.assign(SaveAccountEmailController, SaveAccountEmailController),
    ShowAccountPasswordController: Object.assign(ShowAccountPasswordController, ShowAccountPasswordController),
    CreateFirstAccountController: Object.assign(CreateFirstAccountController, CreateFirstAccountController),
    ShowAccountTwoStepController: Object.assign(ShowAccountTwoStepController, ShowAccountTwoStepController),
    ShowAccountScanController: Object.assign(ShowAccountScanController, ShowAccountScanController),
    ShowAccountBackupCodesController: Object.assign(ShowAccountBackupCodesController, ShowAccountBackupCodesController),
    ShowAccountDoneController: Object.assign(ShowAccountDoneController, ShowAccountDoneController),
}

export default AccountSetup