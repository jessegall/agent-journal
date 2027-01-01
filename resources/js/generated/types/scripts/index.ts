import { PageActionData, RecordReaderData, PagePanelData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, ShippedPartData, PageComponentData, ListPageItemData, CreationFormData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, DomainSwitchData, SettingGroupData, SectionLinkGroupData, SettingSearchSectionData } from '../core';
import { ProfileTabData, ProfilePageData, ProfileAgentData, ProfileImageData, AddressRequestData, ProfileOptionsData } from '../profiles';
import { ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, DockItemData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatComposerTopData, ChatConversationData, ChatStartData } from '../chat';
export type ActorPayload = {
readonly id: string,
readonly name: string,
readonly type: string,
};
export type ActorStoreNode = {
readonly name: string,
readonly start: OperandNode,
readonly line: number,
readonly alias: string | null,
type: string,
};
export type AgentStorePage = {
store: ScriptStorePanelData,
clearStore: PageActionData,
reader: RecordReaderData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AndNode = {
readonly conditions: ConditionNode[],
type: string,
};
export type ArgumentNode = {
readonly name: string,
readonly value: OperandNode,
readonly position: SourcePositionData,
};
export type ArithmeticNode = {
readonly left: OperandNode,
readonly right: OperandNode,
readonly position: SourcePositionData,
type: string,
};
export type BlockNode = {
readonly scope: string | null,
readonly trigger: string,
readonly valuesName: string,
readonly children: ScriptNode[],
readonly line: number,
};
export type ChatPageInput = {
readonly inboxId: string,
};
export type ClearNode = {
readonly store: string,
readonly name: string,
readonly line: number,
type: string,
};
export type ComparisonNode = {
readonly left: OperandNode,
readonly right: OperandNode,
type: string,
};
export type CompiledScriptData = {
readonly stores: StoreNode[],
readonly blocks: BlockNode[],
readonly uses: string[],
};
export type ConditionGroupNode = {
readonly conditions: ConditionNode[],
type: string,
};
export type ConditionNode = {
type: string,
};
export type CreateMessageInput = {
readonly inboxId: string,
readonly body: string,
};
export type CreateMessageRequestedPayload = {
readonly inboxId: string,
readonly body: string,
};
export type CreateScriptData = {
readonly name: string,
readonly source: string,
};
export type CreateScriptTestRunData = {
readonly cases: ScriptTestCaseData[],
readonly text?: string,
};
export type DeclarationNode = {
line: number,
type: string,
};
export type DenyNode = {
readonly value: OperandNode,
readonly line: number,
type: string,
};
export type DifferenceNode = {
readonly left: OperandNode,
readonly right: OperandNode,
readonly position: SourcePositionData,
type: string,
};
export type DispatchNode = {
readonly command: string,
readonly arguments: ArgumentNode[],
readonly line: number,
type: string,
};
export type FieldNode = {
readonly path: string[],
readonly position: SourcePositionData,
type: string,
};
export type ForEachNode = {
readonly name: string,
readonly list: OperandNode,
readonly children: ScriptNode[],
readonly line: number,
type: string,
};
export type GlobalScopeNode = {
readonly scope: string,
readonly line: number,
type: string,
};
export type GlobalStoreNode = {
readonly name: string,
readonly start: OperandNode,
readonly line: number,
readonly alias: string | null,
type: string,
};
export type HandlerNode = {
readonly triggerName: string,
readonly valuesName: string,
readonly statements: ScriptNode[],
readonly position: SourcePositionData,
readonly endLine: number,
readonly line: number,
readonly trigger: undefined | null,
type: string,
};
export type IfNode = {
readonly condition: ConditionNode,
readonly conditionText: string,
readonly children: ScriptNode[],
readonly otherwise: ScriptNode[],
readonly line: number,
type: string,
};
export type ListNode = {
readonly values: OperandNode[],
readonly position: SourcePositionData,
type: string,
};
export type LiteralNode = {
readonly value: any,
readonly position: SourcePositionData,
type: string,
};
export type LocalScopeNode = {
readonly scope: string,
readonly line: number,
type: string,
};
export type LocalStoreNode = {
readonly name: string,
readonly start: OperandNode,
readonly line: number,
readonly alias: string | null,
type: string,
};
export type MessageCreatedPayload = {
readonly inboxId: string,
readonly messageId: string,
readonly number: number,
readonly authorId: string,
readonly body: string,
};
export type MessageReadPayload = {
readonly inboxId: string,
readonly messageId: string,
readonly number: number,
readonly readerId: string,
};
export type MissingConditionNode = {
readonly words: string,
type: string,
};
export type MissingStatementNode = {
readonly words: string,
readonly line: number,
type: string,
};
export type NotNode = {
readonly condition: ConditionNode,
type: string,
};
export type OpenScriptPageData = {
readonly address: string,
};
export type OperandNode = {
type: string,
position: SourcePositionData,
};
export type OrNode = {
readonly conditions: ConditionNode[],
type: string,
};
export type PredicateNode = {
readonly operand: OperandNode,
type: string,
};
export type ProfileScriptsPage = {
scripts: ProfileScriptsPanelData,
reader: RecordReaderData,
originals?: ShippedPartData[],
tabs: ProfileTabData[],
tab: string,
panel: PagePanelData,
profile: ProfilePageData,
profileAgent: ProfileAgentData,
profileImage: ProfileImageData,
addressRequests: AddressRequestData[],
profileOptions: ProfileOptionsData,
formActions: PageActionData[],
words: Record<string, string>,
formSections: PageComponentData[],
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProfileScriptsPanelData = {
readonly title: string,
readonly emptyLine: string,
readonly items: ListPageItemData[],
readonly createHref: string,
readonly binding: string,
readonly nameLabel: string,
readonly sourceLabel: string,
readonly createLabel: string,
};
export type PromptPayload = {
readonly event: string,
readonly prompt: string,
};
export type ReadMessageInput = {
readonly messageId: string,
};
export type RedirectNode = {
readonly page: string,
readonly value: OperandNode,
readonly line: number,
type: string,
};
export type RequireNode = {
readonly condition: ConditionNode,
readonly conditionText: string,
readonly line: number,
type: string,
};
export type ScriptAccess = {
readonly seenSource: string | null,
};
export type ScriptActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ScriptBindingPresence = {
readonly isRegistered: boolean,
};
export type ScriptChatPage = {
chatId: string,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptChatStartPage = {
start: ChatStartData,
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptCompilationData = {
readonly problems: ScriptProblemData[],
readonly flows: ScriptFlowData[],
readonly scopeNotice?: string,
};
export type ScriptCompilationPage = {
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptDeliveryData = {
readonly isReadInReply: boolean,
readonly occurrenceKey: string | null,
readonly scriptName: string | null,
};
export type ScriptFixData = {
readonly label: string,
readonly line: number,
readonly column: number,
readonly length: number,
readonly text: string,
};
export type ScriptFlowData = {
readonly trigger: string,
readonly line: number,
readonly endLine: number,
readonly steps: ScriptFlowStepData[],
};
export type ScriptFlowPage = {
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptFlowStepData = {
readonly keyword: string,
readonly text: string | null,
readonly line: number,
readonly yes: ScriptFlowStepData[],
readonly no: ScriptFlowStepData[],
};
export type ScriptGrammarWord = 'END' | 'ELSE' | 'AS' | 'IN' | 'AND' | 'OR' | 'NOT';
export type ScriptListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type ScriptNameData = {
readonly name: string,
readonly key: string,
readonly values: ScriptValueData[],
readonly valuesName: string | null,
};
export type ScriptNode = {
line: number,
type: string,
};
export type ScriptNotice = {
readonly agentActorId: string,
readonly occurrenceKey: string,
readonly notice: string,
};
export type ScriptPanelPageLayout = {
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptPieceType = 'import' | 'global_scope' | 'store' | 'local_scope' | 'block' | 'other';
export type ScriptProblemData = {
readonly line: number,
readonly column: number,
readonly length: number,
readonly message: string,
readonly fix: ScriptFixData | null,
};
export type ScriptReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type ScriptReadingData = {
readonly id: string,
readonly name: string,
readonly source: string,
readonly problems: ScriptProblemData[],
};
export type ScriptResource = {
readonly id: string,
readonly actorId: string,
readonly bindingId: string | null,
readonly name: string,
readonly source: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly missing: string[],
readonly bindingType: string | null,
readonly approvedRevision: ScriptRevisionResource | null,
readonly newestRevision: ScriptRevisionResource | null,
readonly newestRevisions: ScriptRevisionResource[],
readonly newestTestRuns: ScriptTestRunResource[],
readonly revisions: ScriptRevisionResource[],
readonly storeValues: ScriptStoreValueResource[],
readonly testRuns: ScriptTestRunResource[],
};
export type ScriptRevisionResource = {
readonly id: string,
readonly scriptId: string,
readonly actorId: string,
readonly number: number,
readonly source: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly compiled: CompiledScriptData | null,
readonly root: ScriptResource | null,
};
export type ScriptStoreItemData = {
readonly key: string,
readonly name: string,
readonly owner: string,
readonly value: string,
readonly changed: string,
readonly clear?: PageActionData,
};
export type ScriptStorePage = {
store: ScriptStorePanelData,
clearStore: PageActionData,
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptStorePanelData = {
readonly emptyLine: string,
readonly moreLine: string | null,
readonly items: ScriptStoreItemData[],
};
export type ScriptStoreValueResource = {
readonly id: string,
readonly scriptId: string | null,
readonly actorId: string | null,
readonly name: string,
readonly value: StoreValueData,
readonly createdAt: string,
readonly updatedAt: string,
readonly script: ScriptResource | null,
};
export type ScriptTestCaseData = {
readonly trigger: string,
readonly situation: string,
readonly actorType: string,
readonly expected: ScriptTestOutcome,
readonly expectedText?: string,
readonly values: Record<string, any>,
};
export type ScriptTestItemData = {
readonly trigger: string,
readonly situation: string,
readonly hasPassed: boolean,
readonly resultLabel: string,
readonly given: string,
readonly expected: string,
readonly commands: string,
readonly lines: number[],
};
export type ScriptTestOutcome = 'nothing' | 'output' | 'refusal';
export type ScriptTestPage = {
test: ScriptTestPanelData | null,
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptTestPanelData = {
repeatLabel: string,
note: string,
passedLabel: string,
failedLabel: string | null,
readonly runId: string,
readonly title: string,
readonly line: string,
readonly runs: ScriptTestRunOptionData[],
readonly items: ScriptTestItemData[],
readonly repeatHref: string,
};
export type ScriptTestResultData = {
readonly case: ScriptTestCaseData,
readonly outcome: ScriptTestOutcome,
readonly hasPassed: boolean,
readonly outputs: string[],
readonly commands: string[],
readonly lines: number[],
readonly stores: Record<string, any>,
};
export type ScriptTestRunOptionData = {
readonly value: string,
readonly label: string,
};
export type ScriptTestRunResource = {
passed: number,
readonly id: string,
readonly scriptId: string,
readonly actorId: string,
readonly number: number,
readonly source: string,
readonly results: ScriptTestResultData[],
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ScriptResource | null,
};
export type ScriptTextData = {
readonly id: string,
readonly source: string,
};
export type ScriptType = 'text' | 'number' | 'yes_no' | 'list';
export type ScriptValueData = {
readonly name: string,
readonly type: string,
readonly help: string | null,
};
export type ScriptVersionData = {
readonly number: number,
readonly savedBy: string,
readonly savedAt: string | null,
readonly source: string,
readonly isCurrent: boolean,
readonly sourceBefore: string | null,
};
export type ScriptVersionsPage = {
versions: ScriptVersionsPanelData,
reader: RecordReaderData,
vocabulary: ScriptVocabularyData,
script: ScriptTextData,
compilation: ScriptCompilationData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptVersionsPanelData = {
readonly title: string,
readonly turnBackLabel: string,
readonly currentLabel: string,
readonly updateHref: string,
readonly currentSource: string,
readonly versions: ScriptVersionData[],
};
export type ScriptVocabulary = {
readonly names: string[],
};
export type ScriptVocabularyData = {
readonly keywords: ScriptWordData[],
readonly comparisons: ScriptWordData[],
readonly grammarWords: string[],
readonly triggers: ScriptNameData[],
readonly commands: ScriptNameData[],
readonly scopes: string[],
readonly pages: string[],
readonly enums: string[],
};
export type ScriptWordData = {
readonly words: string,
readonly help: string,
};
export type ScriptsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScriptsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SendNode = {
readonly value: OperandNode,
readonly line: number,
type: string,
};
export type SessionPayload = {
readonly event: string,
};
export type SetNode = {
readonly name: string,
readonly value: OperandNode,
readonly line: number,
type: string,
};
export type SetScriptStoreValueData = {
readonly name: string,
readonly value: StoreValueData,
};
export type SourcePositionData = {
readonly line: number,
readonly column: number,
readonly length: number,
};
export type StopNode = {
readonly line: number,
type: string,
};
export type StopPayload = {
readonly event: string,
readonly closingWords: string,
readonly isAfterRefusedStop: boolean,
readonly changedFiles: string[],
};
export type StoreNode = {
readonly name: string,
readonly start: OperandNode,
readonly line: number,
readonly alias: string | null,
type: string,
};
export type StoreValueData = {
readonly value: any,
};
export type SumNode = {
readonly left: OperandNode,
readonly right: OperandNode,
readonly position: SourcePositionData,
type: string,
};
export type SyntaxPieceType = 'text' | 'value' | 'condition' | 'name' | 'arguments' | 'else' | 'new_name' | 'assigned_value' | 'list' | 'alias' | 'choice';
export type TestedSource = object;
export type ToolPayload = {
readonly event: string,
readonly tool: string,
readonly command: string,
};
export type UpdateScriptData = {
readonly name?: string,
readonly source?: string,
};
export type UseNode = {
readonly group: string,
readonly line: number,
type: string,
};
export type UserStorePage = {
store: ScriptStorePanelData,
clearStore: PageActionData,
domainSwitch: DomainSwitchData,
settingsBlock: Record<string, unknown> | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type VarNode = {
readonly name: string,
readonly value: OperandNode,
readonly line: number,
type: string,
};
export const createScriptLimits = {
    "name": 120,
    "source": 20000
}
export const createScriptTestRunLimits = {
    "cases": 50,
    "text": 20000
}
export const scriptTestCaseLimits = {
    "trigger": 200,
    "situation": 200,
    "actorType": 60,
    "expectedText": 500
}
export const setScriptStoreValueLimits = {
    "name": 120
}
export const updateScriptLimits = {
    "name": 120,
    "source": 20000
}
