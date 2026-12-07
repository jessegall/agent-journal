import ChatController from './ChatController'
import SendMessageController from './SendMessageController'
import StartAgentChatController from './StartAgentChatController'
import ChangeAgentProjectsController from './ChangeAgentProjectsController'
import ReadShownController from './ReadShownController'
import ReactToMessageController from './ReactToMessageController'
import SetAgentDispatchController from './SetAgentDispatchController'
import AnswerQuestionController from './AnswerQuestionController'
import UndockController from './UndockController'
import Membership from './Membership'
import RenameChatController from './RenameChatController'
import StartScriptEditorChatController from './StartScriptEditorChatController'
import ReplaceScriptEditorChatController from './ReplaceScriptEditorChatController'
import RemoveScriptEditorChatController from './RemoveScriptEditorChatController'
import AgentChatsController from './AgentChatsController'
import AgentSheetsController from './AgentSheetsController'

const Controllers = {
    ChatController: Object.assign(ChatController, ChatController),
    SendMessageController: Object.assign(SendMessageController, SendMessageController),
    StartAgentChatController: Object.assign(StartAgentChatController, StartAgentChatController),
    ChangeAgentProjectsController: Object.assign(ChangeAgentProjectsController, ChangeAgentProjectsController),
    ReadShownController: Object.assign(ReadShownController, ReadShownController),
    ReactToMessageController: Object.assign(ReactToMessageController, ReactToMessageController),
    SetAgentDispatchController: Object.assign(SetAgentDispatchController, SetAgentDispatchController),
    AnswerQuestionController: Object.assign(AnswerQuestionController, AnswerQuestionController),
    UndockController: Object.assign(UndockController, UndockController),
    Membership: Object.assign(Membership, Membership),
    RenameChatController: Object.assign(RenameChatController, RenameChatController),
    StartScriptEditorChatController: Object.assign(StartScriptEditorChatController, StartScriptEditorChatController),
    ReplaceScriptEditorChatController: Object.assign(ReplaceScriptEditorChatController, ReplaceScriptEditorChatController),
    RemoveScriptEditorChatController: Object.assign(RemoveScriptEditorChatController, RemoveScriptEditorChatController),
    AgentChatsController: Object.assign(AgentChatsController, AgentChatsController),
    AgentSheetsController: Object.assign(AgentSheetsController, AgentSheetsController),
}

export default Controllers