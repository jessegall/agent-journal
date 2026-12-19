import { RecordReaderData, PublicationReviewData, InstructionPreviewData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PageActionData, CreationFormData, Icon, IconMark, MenuReferenceData, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData } from '../core';
import { ActorResource } from '../actors';
export type CreateUserInstructionData = {
readonly name: string,
readonly body: string,
readonly isEnabled: boolean,
};
export type InstructionShowPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type InstructionsIndexPage = {
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type InstructionsPageLayout = {
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ShippedInstructionShowPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type UpdateUserInstructionData = {
readonly name?: string,
readonly body?: string,
readonly isEnabled?: boolean,
};
export type UserInstructionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type UserInstructionListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: IconMark | null,
readonly markLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
export type UserInstructionReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
};
export type UserInstructionResource = {
readonly id: string,
readonly textActorId: string | null,
readonly name: string,
readonly body: string,
readonly textDigest: string | null,
readonly isEnabled: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly textActor: ActorResource | null,
};
