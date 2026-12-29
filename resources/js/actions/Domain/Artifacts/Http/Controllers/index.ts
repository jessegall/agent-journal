import ShowStillScreenController from './ShowStillScreenController'
import DownloadArtifactController from './DownloadArtifactController'
import CheckDesignSystemController from './CheckDesignSystemController'
import CreateDesignSystemController from './CreateDesignSystemController'

const Controllers = {
    ShowStillScreenController: Object.assign(ShowStillScreenController, ShowStillScreenController),
    DownloadArtifactController: Object.assign(DownloadArtifactController, DownloadArtifactController),
    CheckDesignSystemController: Object.assign(CheckDesignSystemController, CheckDesignSystemController),
    CreateDesignSystemController: Object.assign(CreateDesignSystemController, CreateDesignSystemController),
}

export default Controllers