import ShowFileContentController from './ShowFileContentController'
import CreateChatController from './CreateChatController'
import WriteChatMessageController from './WriteChatMessageController'
import OwnMessageController from './OwnMessageController'
import OpenChatController from './OpenChatController'
import UpdateChatAgentController from './UpdateChatAgentController'
import MoveChatTabController from './MoveChatTabController'
import CloseChatTabController from './CloseChatTabController'
import KeepOnlyChatTabController from './KeepOnlyChatTabController'
import PinChatTabController from './PinChatTabController'
import UnpinChatTabController from './UnpinChatTabController'
import AddChatFavoriteController from './AddChatFavoriteController'
import RemoveChatFavoriteController from './RemoveChatFavoriteController'
import RenameChatController from './RenameChatController'
import ArchiveChatController from './ArchiveChatController'
import UnarchiveChatController from './UnarchiveChatController'
import DeleteChatController from './DeleteChatController'
import ChatReactionController from './ChatReactionController'
import DownloadChatUploadController from './DownloadChatUploadController'
import ShareChatUploadController from './ShareChatUploadController'
import DeleteChatUploadController from './DeleteChatUploadController'

const Controllers = {
    ShowFileContentController: Object.assign(ShowFileContentController, ShowFileContentController),
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    OwnMessageController: Object.assign(OwnMessageController, OwnMessageController),
    OpenChatController: Object.assign(OpenChatController, OpenChatController),
    UpdateChatAgentController: Object.assign(UpdateChatAgentController, UpdateChatAgentController),
    MoveChatTabController: Object.assign(MoveChatTabController, MoveChatTabController),
    CloseChatTabController: Object.assign(CloseChatTabController, CloseChatTabController),
    KeepOnlyChatTabController: Object.assign(KeepOnlyChatTabController, KeepOnlyChatTabController),
    PinChatTabController: Object.assign(PinChatTabController, PinChatTabController),
    UnpinChatTabController: Object.assign(UnpinChatTabController, UnpinChatTabController),
    AddChatFavoriteController: Object.assign(AddChatFavoriteController, AddChatFavoriteController),
    RemoveChatFavoriteController: Object.assign(RemoveChatFavoriteController, RemoveChatFavoriteController),
    RenameChatController: Object.assign(RenameChatController, RenameChatController),
    ArchiveChatController: Object.assign(ArchiveChatController, ArchiveChatController),
    UnarchiveChatController: Object.assign(UnarchiveChatController, UnarchiveChatController),
    DeleteChatController: Object.assign(DeleteChatController, DeleteChatController),
    ChatReactionController: Object.assign(ChatReactionController, ChatReactionController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    ShareChatUploadController: Object.assign(ShareChatUploadController, ShareChatUploadController),
    DeleteChatUploadController: Object.assign(DeleteChatUploadController, DeleteChatUploadController),
}

export default Controllers