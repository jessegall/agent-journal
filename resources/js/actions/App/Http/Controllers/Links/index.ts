import LinkRecordsController from './LinkRecordsController'
import UnlinkRecordsController from './UnlinkRecordsController'

const Links = {
    LinkRecordsController: Object.assign(LinkRecordsController, LinkRecordsController),
    UnlinkRecordsController: Object.assign(UnlinkRecordsController, UnlinkRecordsController),
}

export default Links