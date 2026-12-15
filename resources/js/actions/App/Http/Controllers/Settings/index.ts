import RequestUpdateController from './RequestUpdateController'
import UpdateSettingController from './UpdateSettingController'
import ResetSettingController from './ResetSettingController'

const Settings = {
    RequestUpdateController: Object.assign(RequestUpdateController, RequestUpdateController),
    UpdateSettingController: Object.assign(UpdateSettingController, UpdateSettingController),
    ResetSettingController: Object.assign(ResetSettingController, ResetSettingController),
}

export default Settings