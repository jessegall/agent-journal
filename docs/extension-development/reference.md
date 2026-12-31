# Lists

What you can add to, and the marks you can put on a class. Every name links to its file; the text above the class
says exactly what each method gives back.

## Contracts you can add to

Write a class that implements the contract, and name it under `extensions` in `#[Registers]`.
[Work with other domains](other-domains.md#add-to-another-domain) shows one from start to end. A contract of another
domain works only while that domain runs, so name the domain in `dependencies()`.

### For agents

| You want | Contract | An example |
|---|---|---|
| a part of what an agent reads when it starts | [`OverviewSection`](../../app/Engine/Overview/Contracts/OverviewSection.php) | [`TaskOverviewSection`](../../domain/Tasks/src/Overview/TaskOverviewSection.php) |
| something added to what an agent reads of a record | [`OverviewExtension`](../../app/Mcp/Contracts/OverviewExtension.php) | [`CommentsOverviewExtension`](../../domain/Comments/src/Mcp/CommentsOverviewExtension.php) |
| tools that not every agent has, such as those of one project | [`ToolExtension`](../../app/Mcp/Contracts/ToolExtension.php) | [`PluginToolExtension`](../../domain/Plugins/src/Mcp/PluginToolExtension.php) |
| instructions of your own | [`InstructionSource`](../../app/Engine/Instructions/Contracts/InstructionSource.php) | [`UserInstructionSource`](../../domain/Instructions/src/Instructions/UserInstructionSource.php) |
| leave a piece of the instructions out for some agents | [`InstructionFilter`](../../app/Engine/Instructions/Contracts/InstructionFilter.php) | [`StartedAgentInstructionFilter`](../../domain/Delegation/src/Instructions/StartedAgentInstructionFilter.php) |
| a word between double braces in instructions | [`InstructionPlaceholder`](../../app/Engine/Instructions/Contracts/InstructionPlaceholder.php) | [`ContainerPlaceholder`](../../app/Engine/Instructions/Placeholders/ContainerPlaceholder.php) |
| something an agent searches beside the records | [`SearchSource`](../../app/Engine/Search/Contracts/SearchSource.php) | [`HelpSearchSource`](../../app/Engine/Help/HelpSearchSource.php) |
| help pages from elsewhere than your own package | [`HelpSource`](../../app/Engine/Help/Contracts/HelpSource.php) | [`PluginHelpSource`](../../domain/Plugins/src/Support/PluginHelpSource.php) |
| tools from elsewhere in the list of all tools in Help | [`ToolGroupSource`](../../app/Mcp/Contracts/ToolGroupSource.php) | [`PluginToolGroupSource`](../../domain/Plugins/src/Support/PluginToolGroupSource.php) |
| files an agent gets in its folder | [`AgentFileSource`](../../app/Engine/Publishing/Contracts/AgentFileSource.php) | [`InstructionFileSource`](../../app/Engine/Instructions/InstructionFileSource.php) |
| something in the container an agent runs in | [`ContainerExtension`](../../app/Engine/Drivers/Contracts/ContainerExtension.php) | [`TextFilesMount`](../../app/Engine/Texts/TextFilesMount.php) |
| something a profile may allow, one by one | [`ProfileGrant`](../../domain/Profiles/src/Contracts/ProfileGrant.php) | [`ProfileSecretGrant`](../../domain/Secrets/src/Support/ProfileSecretGrant.php) |

### On pages

| You want | Contract | An example |
|---|---|---|
| an example of a page | [`PageExample`](../../app/Http/Examples/Contracts/PageExample.php) | [`PlansExample`](../../domain/Plans/src/Examples/PlansExample.php) |
| items in a menu that is already there | [`MenuExtension`](../../app/Http/Menus/Contracts/MenuExtension.php) | [`CommentMenuExtension`](../../domain/Comments/src/Http/Menus/CommentMenuExtension.php) |
| a menu of your own | [`LazyMenu`](../../app/Http/Menus/Contracts/LazyMenu.php) | [`RecordMenu`](../../app/Http/Menus/RecordMenu.php) |
| a part of the page of any record, such as below its text | [`ReaderExtension`](../../app/Http/Pages/Contracts/ReaderExtension.php) | [`CommentsReaderExtension`](../../domain/Comments/src/Http/CommentsReaderExtension.php) |
| a card on the first page of another domain | [`LandingWay`](../../app/Http/Layouts/Contracts/LandingWay.php) | [`NewChatLandingWay`](../../domain/Chat/src/Http/Ways/NewChatLandingWay.php) |
| decide the menu at the left: its order, its groups and what leaves it | [`NavigationExtension`](../../app/Engine/Domains/Contracts/NavigationExtension.php) | [`NavigationOrder`](../../app/Engine/Domains/NavigationOrder.php) |
| rows of your own records in that menu | [`NavigationRowSource`](../../app/Engine/Domains/Contracts/NavigationRowSource.php) | [`NoteTitleSource`](../../tests/Fixtures/Packages/test-extension/src/Http/NoteTitleSource.php) |
| rows added above and under the rows of another, with a number | [`NavigationRowAddition`](../../app/Engine/Domains/Contracts/NavigationRowAddition.php) | [`LoanNavigationExtension`](../../tests/Fixtures/Packages/test-library/domain/Loans/src/Http/LoanNavigationExtension.php) |
| a number behind a page in that menu | [`NavigationCountSource`](../../app/Engine/Domains/Contracts/NavigationCountSource.php) | [`NoteCounter`](../../tests/Fixtures/Packages/test-extension/src/Http/NoteCounter.php) |
| who sees which page | [`PageVisibility`](../../app/Engine/Domains/Contracts/PageVisibility.php) | [`NotesVisibility`](../../tests/Fixtures/Packages/test-extension/src/Http/NotesVisibility.php) |
| a part of the page of a project | [`ProjectPagePart`](../../domain/Projects/src/Contracts/ProjectPagePart.php) | [`ProjectTasksPart`](../../domain/Tasks/src/Http/Extensions/ProjectTasksPart.php) |
| something in the preview of instructions | [`InstructionPreviewExtension`](../../app/Http/Pages/Contracts/InstructionPreviewExtension.php) | [`ReplacedSkillPreviewExtension`](../../domain/Skills/src/Instructions/ReplacedSkillPreviewExtension.php) |

### In a chat

| You want | Contract | An example |
|---|---|---|
| a tab with your records | [`ChatRecordSource`](../../domain/Chat/src/Contracts/ChatRecordSource.php) | [`ChatTaskSource`](../../domain/Tasks/src/Http/ChatTaskSource.php) |
| how your records look in that tab | [`PanelItemSource`](../../domain/Chat/src/Contracts/PanelItemSource.php) | [`TaskPanelItemSource`](../../domain/Tasks/src/Http/TaskPanelItemSource.php) |
| your records in the conversation | [`RecordMoments`](../../domain/Chat/src/Contracts/RecordMoments.php) | [`CommentMoments`](../../domain/Comments/src/Http/CommentMoments.php) |
| a button at the message field | [`ComposerInsertion`](../../domain/Chat/src/Contracts/ComposerInsertion.php) | [`InsertSecret`](../../domain/Secrets/src/Chat/InsertSecret.php) |
| a choice when a chat starts | [`NewAgentChoice`](../../domain/Chat/src/Contracts/NewAgentChoice.php) | [`NewAgentImage`](../../domain/Toolkits/src/Http/Extensions/NewAgentImage.php) |
| a setting in the menu of the agent | [`AgentMenuSetting`](../../domain/Chat/src/Contracts/AgentMenuSetting.php) | [`AgentCompactionSetting`](../../domain/Chat/src/Http/AgentCompactionSetting.php) |
| what the user has to do first, above the chat | [`ChatNoticeSource`](../../domain/Chat/src/Contracts/ChatNoticeSource.php) | [`TerminalChatNotice`](../../domain/Terminals/src/Http/Extensions/TerminalChatNotice.php) |

### Automations

| You want | Contract | An example |
|---|---|---|
| something an automation can do | [`Action`](../../domain/Automation/src/Contracts/Action.php) | [`MakeTask`](../../domain/Tasks/src/Automation/MakeTask.php) |
| something an automation can wait for, in a record | [`RoutedTrigger`](../../app/Engine/Triggers/Contracts/RoutedTrigger.php) | [`LinkedTaskCompleted`](../../domain/Tasks/src/Triggers/LinkedTaskCompleted.php) |
| something that happens to an agent, for a skill or an automation | [`ActorTrigger`](../../app/Engine/Triggers/Contracts/ActorTrigger.php) | [`TaskGiven`](../../domain/Tasks/src/Triggers/TaskGiven.php) |

### Scripts

| You want | Contract | An example |
|---|---|---|
| an event a script can wait for | [`ScriptTrigger`](../../domain/Scripts/src/Contracts/ScriptTrigger.php), bound with `#[ScriptBinding]` to a [`Trigger`](../../app/Engine/Triggers/Contracts/Trigger.php) | [`TaskCreatedTrigger`](../../domain/Tasks/src/Scripting/TaskCreatedTrigger.php) and [`TaskMade`](../../domain/Tasks/src/Triggers/TaskMade.php) |
| a command a script may run | [`DispatchableCommand`](../../domain/Scripts/src/Contracts/DispatchableCommand.php) | [`CreateMessageDispatch`](../../domain/Scripts/src/Dispatches/CreateMessageDispatch.php) |
| for whom a script runs | [`ScriptScope`](../../domain/Scripts/src/Contracts/ScriptScope.php) | [`AgentScope`](../../domain/Scripts/src/Scopes/AgentScope.php) |
| a way to compare two values | [`ScriptComparison`](../../domain/Scripts/src/Contracts/ScriptComparison.php) | [`EqualityComparison`](../../domain/Scripts/src/Comparisons/EqualityComparison.php) |
| a yes or no test of one value | [`ScriptPredicate`](../../domain/Scripts/src/Contracts/ScriptPredicate.php) | [`EmptyValuePredicate`](../../domain/Scripts/src/Comparisons/EmptyValuePredicate.php) |
| a new word of the language | [`ScriptKeyword`](../../domain/Scripts/src/Contracts/ScriptKeyword.php) | [`UseKeyword`](../../domain/Scripts/src/Keywords/UseKeyword.php) |

### Tasks, projects and secrets

| You want | Contract | An example |
|---|---|---|
| records of yours that wait until a user answers them | [`WaitingRecordSource`](../../app/Engine/Records/Contracts/WaitingRecordSource.php) | [`WaitingPlanSource`](../../domain/Plans/src/Support/WaitingPlanSource.php) |
| hold back the start of a task until something is done | [`TaskStartGuard`](../../domain/Tasks/src/Contracts/TaskStartGuard.php) | [`PlanTaskGuard`](../../domain/Plans/src/Support/PlanTaskGuard.php) |
| keep a task from being done until something is there | [`TaskEndGuard`](../../domain/Tasks/src/Contracts/TaskEndGuard.php) | [`PlanTaskGuard`](../../domain/Plans/src/Support/PlanTaskGuard.php) |
| refuse what an agent writes, or the inbox it makes | [`AgentMessageGuard`](../../domain/Core/Inboxes/src/Contracts/AgentMessageGuard.php) | [`NotesMessageGuard`](../../tests/Fixtures/Packages/test-extension/src/Messages/NotesMessageGuard.php) |
| show what an agent did and said on a page of yours | [`AgentWorkReader`](../../domain/Chat/src/Contracts/AgentWorkReader.php) | [`NotesAgentPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesAgentPage.php) |
| who else hears of what is said about a record | [`RecordWorkers`](../../domain/Comments/src/Contracts/RecordWorkers.php) | [`TaskWorkers`](../../domain/Tasks/src/Support/TaskWorkers.php) |
| records that belong to a project and stay without it | [`ProjectRecords`](../../domain/Projects/src/Contracts/ProjectRecords.php) | [`ProjectTasks`](../../domain/Tasks/src/Support/ProjectTasks.php) |
| another way to share a secret with an agent | [`SecretShare`](../../domain/Secrets/src/Contracts/SecretShare.php) | [`ProfileSecretGrant`](../../domain/Secrets/src/Support/ProfileSecretGrant.php) |
| which image an agent starts on | [`ToolkitChoiceSource`](../../domain/Toolkits/src/Contracts/ToolkitChoiceSource.php) | [`ProfileToolkitChoiceSource`](../../domain/Profiles/src/Support/ProfileToolkitChoiceSource.php) |

### Outside services

[Bring an outside service](outside-services.md) shows one from start to end.

| You want | Contract | An example |
|---|---|---|
| a service that gives this journal an address on the internet | [`Tunnel`](../../domain/JournalLinks/src/Contracts/Tunnel.php) | [`Ngrok`](../../domain/JournalLinks/src/Tunnels/Ngrok.php) |
| a server that keeps Git repositories | [`VersionControl`](../../domain/Integrations/src/Contracts/VersionControl.php) | [`GitServerVersionControl`](../../domain/Integrations/src/Services/GitServerVersionControl.php) |
| take over a sign-in a program keeps on the machine | [`SignInLine`](../../app/Engine/SignIns/Contracts/SignInLine.php) | [`Ngrok`](../../domain/JournalLinks/src/Tunnels/Ngrok.php) |

### Running and updating

| You want | Contract | An example |
|---|---|---|
| keep only the newest rows of a table | [`Prunable`](../../app/Engine/Pruning/Contracts/Prunable.php) | [`DriverRunHookCall`](../../app/Engine/Sessions/Models/DriverRunHookCall.php) |
| work an update waits for | [`RunningWorkSource`](../../app/Engine/Domains/Contracts/RunningWorkSource.php) | [`RunningStorageWork`](../../domain/Projects/src/Support/RunningStorageWork.php) |
| a line on what stops for good when your domain is switched off | [`SwitchOffNotice`](../../app/Engine/Domains/Contracts/SwitchOffNotice.php) | [`NotesSwitchOffNotice`](../../tests/Fixtures/Packages/test-extension/src/Support/NotesSwitchOffNotice.php) |
| a check before an update starts the new version | [`ReleaseValidator`](../../app/Engine/Domains/Contracts/ReleaseValidator.php) | [`ServiceFileValidator`](../../domain/Integrations/src/Support/ServiceFileValidator.php) |

## Marks on a class

PHP calls these attributes. They stand above a class, a method or a value.

| Mark | What it says |
|---|---|
| [`#[Registers]`](../../app/Engine/Domains/Attributes/Registers.php) | on your domain class: every class of your extension |
| [`#[Route]`](../../app/Http/Screens/Attributes/Route.php) | the address of a page and its name |
| [`#[PageRequest]`](../../app/Http/Screens/Attributes/PageRequest.php) | the request of a page, which says who may see it |
| [`#[PageCommand]`](../../app/Engine/Bus/Attributes/PageCommand.php) | a command that a button or a form may run |
| `#[Policy]` | who may use a command, a tool or a page |
| [`#[Target]`](../../app/Engine/Bus/Attributes/Target.php) | the id on a command that says which record it changes |
| [`#[Child]`](../../app/Engine/Bus/Attributes/Child.php) | the id of a record inside that record |
| [`#[KeepsNewest]`](../../app/Engine/Pruning/Attributes/KeepsNewest.php) | how many rows of a table stay |
| [`#[Searchable]`](../../app/Engine/Search/Attributes/Searchable.php) | which texts of a record the search finds |
| [`#[Mentionable]`](../../domain/Core/Inboxes/src/Attributes/Mentionable.php) | how people name a record in a text |
| [`#[ReloadSignal]`](../../app/Engine/Records/Attributes/ReloadSignal.php) | after which events a page reads a record again |
| [`#[ForRecord]`](../../app/Engine/Records/Attributes/ForRecord.php) | which model a source of a chat is about |
| [`#[ExtendsMenu]`](../../app/Http/Menus/Attributes/ExtendsMenu.php) | which menu your items go in |
| [`#[ContextMenu]`](../../app/Http/Menus/Attributes/ContextMenu.php) | a menu of your own |
| [`#[Dialog]`](../../app/Http/Attributes/Dialog.php) | the dialog of a model or a page |
| [`#[RunEvery]`](../../app/Engine/Domains/Attributes/RunEvery.php) | work that runs every so many minutes |
| [`#[DisplayOnly]`](../../app/Engine/Bus/Attributes/DisplayOnly.php) | work that may fail without harm to the change |
| [`#[Atomic]`](../../app/Engine/Bus/Attributes/Atomic.php) | a command that changes several domains, or none |
| [`#[State]`](../../app/Engine/States/Attributes/State.php) | what steers an agent, and for how long |
| [`#[UseWords]`](../../app/Mcp/Attributes/UseWords.php) | the words the chat shows when an agent uses your tool |
| [`#[RequiresOptionalDomain]`](../../app/Engine/Domains/Attributes/RequiresOptionalDomain.php) | a class that is used only while another domain runs |
| [`#[Trimmed]`](../../app/Engine/Data/Attributes/Trimmed.php) | a text without spaces around it |

## Where to look for more

- Every contract stands in a folder `Contracts`: those of the journal itself under `app`, those of a domain under
  `domain/<name>/src/Contracts`. The domains use the same ones as you, so search for a name to find examples.
- `domain/<name>/src/<Name>Domain.php` shows in one file everything a domain adds.
