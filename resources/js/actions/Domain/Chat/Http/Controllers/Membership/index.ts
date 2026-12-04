import CreateGroupChatController from './CreateGroupChatController'
import StartPairChatController from './StartPairChatController'
import AddParticipantController from './AddParticipantController'
import RemoveParticipantController from './RemoveParticipantController'
import TransferChatController from './TransferChatController'
import LeaveChatController from './LeaveChatController'
import CloseChatController from './CloseChatController'
import RemoveChatController from './RemoveChatController'

const Membership = {
    CreateGroupChatController: Object.assign(CreateGroupChatController, CreateGroupChatController),
    StartPairChatController: Object.assign(StartPairChatController, StartPairChatController),
    AddParticipantController: Object.assign(AddParticipantController, AddParticipantController),
    RemoveParticipantController: Object.assign(RemoveParticipantController, RemoveParticipantController),
    TransferChatController: Object.assign(TransferChatController, TransferChatController),
    LeaveChatController: Object.assign(LeaveChatController, LeaveChatController),
    CloseChatController: Object.assign(CloseChatController, CloseChatController),
    RemoveChatController: Object.assign(RemoveChatController, RemoveChatController),
}

export default Membership