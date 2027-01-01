import ShowFileContentController from './ShowFileContentController'
import OpenLastChatController from './OpenLastChatController'
import CreateChatController from './CreateChatController'
import MarkWaitingChatPageController from './MarkWaitingChatPageController'
import LeaveWaitingChatPageController from './LeaveWaitingChatPageController'
import PlaceChatCardController from './PlaceChatCardController'
import OpenChatMessageController from './OpenChatMessageController'
import OpenChatController from './OpenChatController'
import ReadChatMessagesController from './ReadChatMessagesController'
import MoveChatTabController from './MoveChatTabController'
import CloseChatController from './CloseChatController'
import CloseChatTabsController from './CloseChatTabsController'
import DownloadChatUploadController from './DownloadChatUploadController'
import UpdateChatSettingsController from './UpdateChatSettingsController'
import WriteChatMessageController from './WriteChatMessageController'
import ReportLostMessageController from './ReportLostMessageController'
import UpdateChatAgentController from './UpdateChatAgentController'
import ChatReactionController from './ChatReactionController'

const Controllers = {
    ShowFileContentController: Object.assign(ShowFileContentController, ShowFileContentController),
    OpenLastChatController: Object.assign(OpenLastChatController, OpenLastChatController),
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    MarkWaitingChatPageController: Object.assign(MarkWaitingChatPageController, MarkWaitingChatPageController),
    LeaveWaitingChatPageController: Object.assign(LeaveWaitingChatPageController, LeaveWaitingChatPageController),
    PlaceChatCardController: Object.assign(PlaceChatCardController, PlaceChatCardController),
    OpenChatMessageController: Object.assign(OpenChatMessageController, OpenChatMessageController),
    OpenChatController: Object.assign(OpenChatController, OpenChatController),
    ReadChatMessagesController: Object.assign(ReadChatMessagesController, ReadChatMessagesController),
    MoveChatTabController: Object.assign(MoveChatTabController, MoveChatTabController),
    CloseChatController: Object.assign(CloseChatController, CloseChatController),
    CloseChatTabsController: Object.assign(CloseChatTabsController, CloseChatTabsController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    UpdateChatSettingsController: Object.assign(UpdateChatSettingsController, UpdateChatSettingsController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    ReportLostMessageController: Object.assign(ReportLostMessageController, ReportLostMessageController),
    UpdateChatAgentController: Object.assign(UpdateChatAgentController, UpdateChatAgentController),
    ChatReactionController: Object.assign(ChatReactionController, ChatReactionController),
}

export default Controllers