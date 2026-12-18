import { PageActionData, CreationFormData, Icon, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, PublicationReviewData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
import { ActorResource } from '../actors';
export type CreateSkillData = {
readonly name: string,
readonly description: string,
readonly body: string,
readonly isRequired: boolean,
};
export type SkillActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type SkillListFilter = 'all' | 'required';
export type SkillListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
export type SkillMarkData = {
readonly html: string,
};
export type SkillReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: string | null,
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
export type SkillReaderResource = {
readonly id: string,
readonly skillId: string,
readonly actorId: string,
readonly readAt: string,
readonly root: SkillResource | null,
};
export type SkillReadingData = {
readonly id: string,
readonly number: number,
readonly name: string,
readonly body: string,
};
export type SkillResource = {
readonly id: string,
readonly actorId: string,
readonly textActorId: string | null,
readonly number: number,
readonly name: string,
readonly description: string,
readonly body: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isRequired: boolean,
readonly textDigest: string | null,
readonly folderName: string,
readonly readers: SkillReaderResource[],
readonly textActor: ActorResource | null,
};
export type SkillShowPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type SkillsIndexPage = {
review?: PublicationReviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type SkillsPageLayout = {
review?: PublicationReviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type UpdateSkillData = {
readonly name?: string,
readonly description?: string,
readonly body?: string,
readonly isRequired?: boolean,
};
