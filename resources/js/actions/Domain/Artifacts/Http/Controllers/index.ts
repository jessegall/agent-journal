import ShowReleaseScreenController from './ShowReleaseScreenController'
import ShowStillScreenController from './ShowStillScreenController'
import DownloadArtifactController from './DownloadArtifactController'
import PrepareReleaseController from './PrepareReleaseController'
import RelabelReleaseController from './RelabelReleaseController'
import ShowReleaseFileController from './ShowReleaseFileController'
import IssueLinkController from './IssueLinkController'
import TurnOnLinksController from './TurnOnLinksController'
import EndLinkController from './EndLinkController'
import CheckDesignSystemController from './CheckDesignSystemController'
import CreateDesignSystemController from './CreateDesignSystemController'

const Controllers = {
    ShowReleaseScreenController: Object.assign(ShowReleaseScreenController, ShowReleaseScreenController),
    ShowStillScreenController: Object.assign(ShowStillScreenController, ShowStillScreenController),
    DownloadArtifactController: Object.assign(DownloadArtifactController, DownloadArtifactController),
    PrepareReleaseController: Object.assign(PrepareReleaseController, PrepareReleaseController),
    RelabelReleaseController: Object.assign(RelabelReleaseController, RelabelReleaseController),
    ShowReleaseFileController: Object.assign(ShowReleaseFileController, ShowReleaseFileController),
    IssueLinkController: Object.assign(IssueLinkController, IssueLinkController),
    TurnOnLinksController: Object.assign(TurnOnLinksController, TurnOnLinksController),
    EndLinkController: Object.assign(EndLinkController, EndLinkController),
    CheckDesignSystemController: Object.assign(CheckDesignSystemController, CheckDesignSystemController),
    CreateDesignSystemController: Object.assign(CreateDesignSystemController, CreateDesignSystemController),
}

export default Controllers