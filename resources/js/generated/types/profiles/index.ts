import { Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageActionData, PageLinkData, ToolType, CreationFormData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, RecordReaderData, PagePanelData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type AddressRequestCardData = {
readonly request: AddressRequestData,
readonly label: string,
readonly title: string,
readonly icon: Icon,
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
};
export type NewProfileData = {
readonly meta: string,
readonly agent: ProfileAgentData,
readonly image: ProfileImageData,
readonly access: ProfileAccessData,
readonly choices: ProfileAccessChoicesData,
readonly placeholders: ProfileChoiceData[],
readonly createHref: string,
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
readonly model: string,
readonly effort: string,
readonly drivers: ProfileDriverData[],
};
export type ProfileAgentsPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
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
readonly models: ProfileChoiceData[],
readonly efforts: ProfileChoiceData[],
readonly defaultEffort: string,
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
};
export type ProfileListFilter = 'all' | 'main-agent';
export type ProfileListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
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
};
export type ProfileNewPage = {
newProfile: NewProfileData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProfilePageData = {
readonly top: ProfileTopData,
readonly agent: ProfileAgentData,
readonly image: ProfileImageData,
readonly access: ProfileAccessData,
readonly addressRequests: AddressRequestData[],
readonly choices: ProfileAccessChoicesData,
readonly requirements: ProfileRequirementData[],
readonly isEditable: boolean,
readonly updateHref: string,
readonly delete: PageActionData | null,
};
export type ProfilePanelPageLayout = {
reader: RecordReaderData,
profile: ProfilePageData,
panel: PagePanelData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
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
readonly model: string,
readonly brief: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isMainAgent: boolean,
readonly access: ProfileAccessData,
readonly requirements: ProfileRequirementData[],
readonly key: string | null,
readonly textDigest: string | null,
readonly effort: string,
readonly excludedInstructions: string[],
readonly agents: AgentProfileResource[] | null,
readonly waitingAddressRequests: AddressRequestResource[] | null,
};
export type ProfileShowPage = {
reader: RecordReaderData,
profile: ProfilePageData,
panel: PagePanelData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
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
profile: ProfilePageData,
panel: PagePanelData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProfileTopData = {
readonly name: string,
readonly brief: string,
readonly meta: string,
readonly agentsLabel: string,
readonly agentsHref: string,
};
export type ProfilesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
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
};
export const createProfileLimits = {
    "name": 120,
    "model": 64,
    "effort": 32,
    "toolkitImageId": 26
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
    "toolkitImageId": 26
}
