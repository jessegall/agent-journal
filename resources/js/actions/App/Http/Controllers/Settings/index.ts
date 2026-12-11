import UpdateSettingController from './UpdateSettingController'
import ResetSettingController from './ResetSettingController'

const Settings = {
    UpdateSettingController: Object.assign(UpdateSettingController, UpdateSettingController),
    ResetSettingController: Object.assign(ResetSettingController, ResetSettingController),
}

export default Settings