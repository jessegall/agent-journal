import ProfilesController from './ProfilesController'
import Pages from './Pages'
import Skills from './Skills'
import ProfileScriptController from './ProfileScriptController'
import StartScriptEditorChatController from './StartScriptEditorChatController'
import ReplaceScriptEditorChatController from './ReplaceScriptEditorChatController'
import RemoveScriptEditorChatController from './RemoveScriptEditorChatController'
import ShowProfileDraftController from './ShowProfileDraftController'
import ReadProfileLanguageController from './ReadProfileLanguageController'
import ShowProfileRunController from './ShowProfileRunController'

const Controllers = {
    ProfilesController: Object.assign(ProfilesController, ProfilesController),
    Pages: Object.assign(Pages, Pages),
    Skills: Object.assign(Skills, Skills),
    ProfileScriptController: Object.assign(ProfileScriptController, ProfileScriptController),
    StartScriptEditorChatController: Object.assign(StartScriptEditorChatController, StartScriptEditorChatController),
    ReplaceScriptEditorChatController: Object.assign(ReplaceScriptEditorChatController, ReplaceScriptEditorChatController),
    RemoveScriptEditorChatController: Object.assign(RemoveScriptEditorChatController, RemoveScriptEditorChatController),
    ShowProfileDraftController: Object.assign(ShowProfileDraftController, ShowProfileDraftController),
    ReadProfileLanguageController: Object.assign(ReadProfileLanguageController, ReadProfileLanguageController),
    ShowProfileRunController: Object.assign(ShowProfileRunController, ShowProfileRunController),
}

export default Controllers