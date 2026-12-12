import CreateChatController from './CreateChatController'
import WriteChatMessageController from './WriteChatMessageController'
import ReadChatController from './ReadChatController'
import CloseChatTabController from './CloseChatTabController'
import ToggleChatReactionController from './ToggleChatReactionController'
import DownloadChatUploadController from './DownloadChatUploadController'
import ShareChatUploadController from './ShareChatUploadController'
import AnswerChatQuestionController from './AnswerChatQuestionController'
import OpenScriptChatController from './OpenScriptChatController'
import StartScriptChatController from './StartScriptChatController'

const Controllers = {
    CreateChatController: Object.assign(CreateChatController, CreateChatController),
    WriteChatMessageController: Object.assign(WriteChatMessageController, WriteChatMessageController),
    ReadChatController: Object.assign(ReadChatController, ReadChatController),
    CloseChatTabController: Object.assign(CloseChatTabController, CloseChatTabController),
    ToggleChatReactionController: Object.assign(ToggleChatReactionController, ToggleChatReactionController),
    DownloadChatUploadController: Object.assign(DownloadChatUploadController, DownloadChatUploadController),
    ShareChatUploadController: Object.assign(ShareChatUploadController, ShareChatUploadController),
    AnswerChatQuestionController: Object.assign(AnswerChatQuestionController, AnswerChatQuestionController),
    OpenScriptChatController: Object.assign(OpenScriptChatController, OpenScriptChatController),
    StartScriptChatController: Object.assign(StartScriptChatController, StartScriptChatController),
}

export default Controllers