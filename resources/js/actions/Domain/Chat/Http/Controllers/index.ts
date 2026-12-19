import ShowFileContentController from './ShowFileContentController'
import CreateChatController from './CreateChatController'
import WriteChatMessageController from './WriteChatMessageController'
import OpenChatController from './OpenChatController'
import MoveChatTabController from './MoveChatTabController'
import CloseChatTabController from './CloseChatTabController'
import ChatReactionController from './ChatReactionController'
import DownloadChatUploadController from './DownloadChatUploadController'
import ShareChatUploadController from './ShareChatUploadController'
import DeleteChatUploadController from './DeleteChatUploadController'

const Controllers = {
    ShowFileContentController: Object.assign(ShowFileContentController, ShowFileContentController),
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    OpenChatController: Object.assign(OpenChatController, OpenChatController),
    MoveChatTabController: Object.assign(MoveChatTabController, MoveChatTabController),
    CloseChatTabController: Object.assign(CloseChatTabController, CloseChatTabController),
    ChatReactionController: Object.assign(ChatReactionController, ChatReactionController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    ShareChatUploadController: Object.assign(ShareChatUploadController, ShareChatUploadController),
    DeleteChatUploadController: Object.assign(DeleteChatUploadController, DeleteChatUploadController),
}

export default Controllers