import ShowFileContentController from './ShowFileContentController'
import OpenLastChatController from './OpenLastChatController'
import CreateChatController from './CreateChatController'
import PlaceChatCardController from './PlaceChatCardController'
import OpenChatController from './OpenChatController'
import ReadChatMessagesController from './ReadChatMessagesController'
import MoveChatTabController from './MoveChatTabController'
import CloseChatTabController from './CloseChatTabController'
import KeepOnlyChatTabController from './KeepOnlyChatTabController'
import PinChatTabController from './PinChatTabController'
import UnpinChatTabController from './UnpinChatTabController'
import AddChatFavoriteController from './AddChatFavoriteController'
import RemoveChatFavoriteController from './RemoveChatFavoriteController'
import DownloadChatUploadController from './DownloadChatUploadController'
import RenameChatController from './RenameChatController'
import UpdateChatSettingsController from './UpdateChatSettingsController'
import DeleteChatController from './DeleteChatController'
import WriteChatMessageController from './WriteChatMessageController'
import ReportLostMessageController from './ReportLostMessageController'
import OwnMessageController from './OwnMessageController'
import UpdateChatAgentController from './UpdateChatAgentController'
import ArchiveChatController from './ArchiveChatController'
import UnarchiveChatController from './UnarchiveChatController'
import ChatReactionController from './ChatReactionController'
import ShareChatUploadController from './ShareChatUploadController'
import DeleteChatUploadController from './DeleteChatUploadController'

const Controllers = {
    ShowFileContentController: Object.assign(ShowFileContentController, ShowFileContentController),
    OpenLastChatController: Object.assign(OpenLastChatController, OpenLastChatController),
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    PlaceChatCardController: Object.assign(PlaceChatCardController, PlaceChatCardController),
    OpenChatController: Object.assign(OpenChatController, OpenChatController),
    ReadChatMessagesController: Object.assign(ReadChatMessagesController, ReadChatMessagesController),
    MoveChatTabController: Object.assign(MoveChatTabController, MoveChatTabController),
    CloseChatTabController: Object.assign(CloseChatTabController, CloseChatTabController),
    KeepOnlyChatTabController: Object.assign(KeepOnlyChatTabController, KeepOnlyChatTabController),
    PinChatTabController: Object.assign(PinChatTabController, PinChatTabController),
    UnpinChatTabController: Object.assign(UnpinChatTabController, UnpinChatTabController),
    AddChatFavoriteController: Object.assign(AddChatFavoriteController, AddChatFavoriteController),
    RemoveChatFavoriteController: Object.assign(RemoveChatFavoriteController, RemoveChatFavoriteController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    RenameChatController: Object.assign(RenameChatController, RenameChatController),
    UpdateChatSettingsController: Object.assign(UpdateChatSettingsController, UpdateChatSettingsController),
    DeleteChatController: Object.assign(DeleteChatController, DeleteChatController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    ReportLostMessageController: Object.assign(ReportLostMessageController, ReportLostMessageController),
    OwnMessageController: Object.assign(OwnMessageController, OwnMessageController),
    UpdateChatAgentController: Object.assign(UpdateChatAgentController, UpdateChatAgentController),
    ArchiveChatController: Object.assign(ArchiveChatController, ArchiveChatController),
    UnarchiveChatController: Object.assign(UnarchiveChatController, UnarchiveChatController),
    ChatReactionController: Object.assign(ChatReactionController, ChatReactionController),
    ShareChatUploadController: Object.assign(ShareChatUploadController, ShareChatUploadController),
    DeleteChatUploadController: Object.assign(DeleteChatUploadController, DeleteChatUploadController),
}

export default Controllers