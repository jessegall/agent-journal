import RequestUpdateController from './RequestUpdateController'
import RequestUninstallController from './RequestUninstallController'
import RequestFactoryResetController from './RequestFactoryResetController'
import StopExtensionLookupController from './StopExtensionLookupController'
import ShowExtensionScreenshotController from './ShowExtensionScreenshotController'
import RequestExtensionInstallController from './RequestExtensionInstallController'
import RequestExtensionUninstallController from './RequestExtensionUninstallController'
import RequestExtensionDataDeletionController from './RequestExtensionDataDeletionController'
import ApplyResourcesController from './ApplyResourcesController'
import UpdateSettingController from './UpdateSettingController'
import ResetSettingController from './ResetSettingController'
import OpenDomainSettingsController from './OpenDomainSettingsController'

const Settings = {
    RequestUpdateController: Object.assign(RequestUpdateController, RequestUpdateController),
    RequestUninstallController: Object.assign(RequestUninstallController, RequestUninstallController),
    RequestFactoryResetController: Object.assign(RequestFactoryResetController, RequestFactoryResetController),
    StopExtensionLookupController: Object.assign(StopExtensionLookupController, StopExtensionLookupController),
    ShowExtensionScreenshotController: Object.assign(ShowExtensionScreenshotController, ShowExtensionScreenshotController),
    RequestExtensionInstallController: Object.assign(RequestExtensionInstallController, RequestExtensionInstallController),
    RequestExtensionUninstallController: Object.assign(RequestExtensionUninstallController, RequestExtensionUninstallController),
    RequestExtensionDataDeletionController: Object.assign(RequestExtensionDataDeletionController, RequestExtensionDataDeletionController),
    ApplyResourcesController: Object.assign(ApplyResourcesController, ApplyResourcesController),
    UpdateSettingController: Object.assign(UpdateSettingController, UpdateSettingController),
    ResetSettingController: Object.assign(ResetSettingController, ResetSettingController),
    OpenDomainSettingsController: Object.assign(OpenDomainSettingsController, OpenDomainSettingsController),
}

export default Settings