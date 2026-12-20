import RequestUpdateController from './RequestUpdateController'
import RequestUninstallController from './RequestUninstallController'
import RequestFactoryResetController from './RequestFactoryResetController'
import UpdateSettingController from './UpdateSettingController'
import ResetSettingController from './ResetSettingController'

const Settings = {
    RequestUpdateController: Object.assign(RequestUpdateController, RequestUpdateController),
    RequestUninstallController: Object.assign(RequestUninstallController, RequestUninstallController),
    RequestFactoryResetController: Object.assign(RequestFactoryResetController, RequestFactoryResetController),
    UpdateSettingController: Object.assign(UpdateSettingController, UpdateSettingController),
    ResetSettingController: Object.assign(ResetSettingController, ResetSettingController),
}

export default Settings