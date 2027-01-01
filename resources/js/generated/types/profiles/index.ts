import { Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageActionData, PageLinkData, ToolType, RecordReaderData, ShippedPartData, PagePanelData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, CreationFormData, DriverMarkData, ListFactsData, ShippedStateData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type AddressRequestCardData = {
readonly request: AddressRequestData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type AddressRequestData = {
readonly id: string,
readonly profileName: string,
readonly requesterName: string,
readonly addresses: string[],
readonly reason: string,
readonly allow: PageActionData | null,
readonly deny: PageActionData | null,
};
export type AddressRequestResource = {
readonly id: string,
readonly profileId: string,
readonly actorId: string,
readonly joinedActorIds: string[],
readonly addresses: ProfileAddressData[],
readonly reason: string,
readonly status: AddressRequestStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly profile: ProfileResource | null,
};
export type AddressRequestStatus = 'waiting' | 'allowed' | 'refused';
export type AgentProfileResource = {
readonly id: string,
readonly profileId: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ProfileResource | null,
};
export type CreateHiddenProfileData = {
readonly key: string,
readonly profile: CreateProfileData,
};
export type CreateProfileData = {
readonly name: string,
readonly driver: string,
readonly model: string,
readonly brief: string,
readonly effort?: string,
readonly isMainAgent: boolean,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
readonly excludedInstructions?: string[],
readonly toolkitImageId?: string,
readonly choices?: DriverChoiceData[],
readonly description?: string,
readonly skillIds?: string[],
};
export type DriverChoiceData = {
readonly driver: string,
readonly model: string,
readonly effort: string,
};
export type DuplicateProfileData = {
readonly name?: string,
};
export type NewProfileData = {
readonly agent: ProfileAgentData,
readonly model: string,
readonly effort: string,
readonly access: ProfileAccessData,
readonly placeholders: ProfileChoiceData[],
readonly createHref: string,
readonly name: string,
readonly description: string,
readonly brief: string,
readonly choices: DriverChoiceData[],
};
export type ProfileAccessChoicesData = {
readonly tools: ProfileChoiceData[],
readonly journalTools: ProfileChoiceData[],
readonly grants: ProfileGrantChoicesData[],
};
export type ProfileAccessData = {
readonly tools: ToolType[],
readonly journalTools: string[],
readonly folders: string[],
readonly canStartAgents: boolean,
readonly canStartNativeAgents: boolean,
readonly grants: Record<string, string[]>,
readonly addresses: ProfileAddressData[],
readonly canOpenAddresses: boolean,
readonly onlyReads: boolean,
readonly onlyCommits: boolean,
};
export type ProfileAccessPage = {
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
export type ProfileActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ProfileAddressData = {
readonly address: string,
readonly port: number,
};
export type ProfileAgentData = {
readonly driver: string,
readonly drivers: ProfileDriverData[],
};
export type ProfileAgentsPage = {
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
export type ProfileBriefPage = {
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
export type ProfileChoiceData = {
readonly value: string,
readonly label: string,
};
export type ProfileDriverData = {
readonly value: string,
readonly label: string,
readonly mark: DriverMarkData,
readonly models: ProfileChoiceData[],
readonly efforts: ProfileChoiceData[],
readonly defaultEffort: string,
readonly model: string,
readonly effort: string,
readonly usedUp: string | null,
readonly runsNow: boolean,
};
export type ProfileGrantChoicesData = {
readonly key: string,
readonly label: string,
readonly options: ProfileChoiceData[],
};
export type ProfileImageChoiceData = {
readonly value: string,
readonly label: string,
readonly line: string | null,
readonly state: ReaderStateData | null,
};
export type ProfileImageData = {
readonly value: string,
readonly options: ProfileImageChoiceData[],
readonly imagesHref: string,
readonly search: string | null,
};
export type ProfileListFilter = 'all' | 'main-agent' | 'changed' | 'removed';
export type ProfileListItemData = {
readonly origin: ProfileOriginData | null,
readonly tooltip: string | null,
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
export type ProfileNewPage = {
newProfile: NewProfileData,
words: Record<string, string>,
formSections: PageComponentData[],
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
export type ProfileOptionsData = {
readonly choices: ProfileAccessChoicesData,
readonly placeholders: ProfileChoiceData[],
readonly updateHref: string,
readonly agentsHref: string,
};
export type ProfileOrigin = 'built-in' | 'changed' | 'plugin';
export type ProfileOriginData = {
readonly mark: ProfileOrigin,
readonly label: string,
};
export type ProfilePageData = {
readonly top: ProfileTopData,
readonly access: ProfileAccessData,
readonly requirements: ProfileRequirementData[],
readonly isEditable: boolean,
readonly resetModels: PageActionData | null,
readonly resetSkills: PageActionData | null,
readonly skills: ProfileSkillsData,
readonly shipped: ShippedStateData | null,
};
export type ProfilePanelPageLayout = {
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
export type ProfileRequirementData = {
readonly name: string,
readonly command: string,
};
export type ProfileResource = {
readonly id: string,
readonly actorId: string,
readonly textActorId: string | null,
readonly toolkitImageId: string | null,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly brief: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isMainAgent: boolean,
readonly access: ProfileAccessData,
readonly requirements: ProfileRequirementData[],
readonly key: string | null,
readonly textDigest: string | null,
readonly excludedInstructions: string[],
readonly shippedDigests: Record<string | number, any>,
readonly offeredDigests: Record<string | number, any>,
readonly changedParts: Record<string | number, any>,
readonly replacedParts: Record<string | number, any>,
readonly removedAt: string | null,
readonly choices: DriverChoiceData[],
readonly description: string | null,
readonly skillIds: string[],
readonly effort: string,
readonly model: string,
readonly agents: AgentProfileResource[] | null,
readonly waitingAddressRequests: AddressRequestResource[] | null,
};
export type ProfileShowPage = {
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
export type ProfileShowPageLayout = {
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
export type ProfileSkillData = {
readonly value: string,
readonly label: string,
readonly line: string | null,
};
export type ProfileSkillsData = {
readonly chosen: ProfileSkillData[],
readonly available: ProfileSkillData[],
readonly everyAgent: ProfileSkillData[],
readonly search: string | null,
};
export type ProfileTabData = {
readonly label: string,
readonly href: string,
readonly isOpen: boolean,
};
export type ProfileTopData = {
readonly name: string,
readonly description: string | null,
readonly brief: string,
readonly briefHtml: string,
readonly agentsLabel: string,
readonly origin: ProfileOriginData | null,
};
export type ProfilesIndexPage = {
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
export type ProfilesPageLayout = {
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
export type RequestAddressesData = {
readonly addresses: ProfileAddressData[],
readonly reason: string,
};
export type SwitchProfileInstructionData = {
readonly instructionKey: string,
readonly isGiven: boolean,
};
export type UpdateProfileData = {
readonly name?: string,
readonly driver?: string,
readonly model?: string,
readonly effort?: string,
readonly brief?: string,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
readonly excludedInstructions?: string[],
readonly toolkitImageId?: string,
readonly choices?: DriverChoiceData[],
readonly description?: string,
readonly skillIds?: string[],
};
export const createProfileLimits = {
    "name": 120,
    "model": 64,
    "effort": 32,
    "toolkitImageId": 26,
    "description": 100
}
export const driverChoiceLimits = {
    "driver": 32,
    "model": 64,
    "effort": 32
}
export const duplicateProfileLimits = {
    "name": 120
}
export const profileRequirementLimits = {
    "name": 60,
    "command": 500
}
export const requestAddressesLimits = {
    "reason": 500
}
export const switchProfileInstructionLimits = {
    "instructionKey": 200
}
export const updateProfileLimits = {
    "name": 120,
    "model": 64,
    "effort": 32,
    "toolkitImageId": 26,
    "description": 100
}
