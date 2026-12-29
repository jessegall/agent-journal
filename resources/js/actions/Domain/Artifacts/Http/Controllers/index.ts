import ShowStillScreenController from './ShowStillScreenController'
import DownloadArtifactController from './DownloadArtifactController'
import PrepareReleaseController from './PrepareReleaseController'
import IssueLinkController from './IssueLinkController'
import EndLinkController from './EndLinkController'
import CheckDesignSystemController from './CheckDesignSystemController'
import CreateDesignSystemController from './CreateDesignSystemController'

const Controllers = {
    ShowStillScreenController: Object.assign(ShowStillScreenController, ShowStillScreenController),
    DownloadArtifactController: Object.assign(DownloadArtifactController, DownloadArtifactController),
    PrepareReleaseController: Object.assign(PrepareReleaseController, PrepareReleaseController),
    IssueLinkController: Object.assign(IssueLinkController, IssueLinkController),
    EndLinkController: Object.assign(EndLinkController, EndLinkController),
    CheckDesignSystemController: Object.assign(CheckDesignSystemController, CheckDesignSystemController),
    CreateDesignSystemController: Object.assign(CreateDesignSystemController, CreateDesignSystemController),
}

export default Controllers