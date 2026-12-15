import ShowFileContentController from './ShowFileContentController'
import CreateChatController from './CreateChatController'
import WriteChatMessageController from './WriteChatMessageController'
import ReadChatController from './ReadChatController'
import MoveChatTabController from './MoveChatTabController'
import CloseChatTabController from './CloseChatTabController'
import ToggleChatReactionController from './ToggleChatReactionController'
import DownloadChatUploadController from './DownloadChatUploadController'
import ShareChatUploadController from './ShareChatUploadController'
import OpenScriptChatController from './OpenScriptChatController'
import StartScriptChatController from './StartScriptChatController'

const Controllers = {
    ShowFileContentController: Object.assign(ShowFileContentController, ShowFileContentController),
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    ReadChatController: Object.assign(ReadChatController, ReadChatController),
    MoveChatTabController: Object.assign(MoveChatTabController, MoveChatTabController),
    CloseChatTabController: Object.assign(CloseChatTabController, CloseChatTabController),
    ToggleChatReactionController: Object.assign(ToggleChatReactionController, ToggleChatReactionController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    ShareChatUploadController: Object.assign(ShareChatUploadController, ShareChatUploadController),
    OpenScriptChatController: Object.assign(OpenScriptChatController, OpenScriptChatController),
    StartScriptChatController: Object.assign(StartScriptChatController, StartScriptChatController),
}

export default Controllers