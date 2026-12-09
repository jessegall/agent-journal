import LoginController from './LoginController'
import AppCodeChallengeController from './AppCodeChallengeController'
import BackupCodeChallengeController from './BackupCodeChallengeController'
import OpeningJournalController from './OpeningJournalController'

const Web = {
    LoginController: Object.assign(LoginController, LoginController),
    AppCodeChallengeController: Object.assign(AppCodeChallengeController, AppCodeChallengeController),
    BackupCodeChallengeController: Object.assign(BackupCodeChallengeController, BackupCodeChallengeController),
    OpeningJournalController: Object.assign(OpeningJournalController, OpeningJournalController),
}

export default Web