import { PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, ReaderTitleExtensionData, BreadcrumbData, DriverMarkData, EditorVersionData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
import { RecordCommentsData } from '../comments';
export type ArtifactActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ArtifactCardData = {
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
export type ArtifactCommentsPage = {
comments: RecordCommentsData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactFileResource = {
readonly id: string,
readonly artifactId: string | null,
readonly versionId: string | null,
readonly actorId: string,
readonly uploadId: string | null,
readonly name: string | null,
readonly digest: string,
readonly size: number,
readonly type: ArtifactFileType,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactFileType = 'index' | 'style' | 'screen' | 'part' | 'data' | 'font' | 'finished';
export type ArtifactHeadData = {
readonly title: string,
readonly contextMenu: MenuReferenceData | null,
readonly newest: number,
readonly newestHref: string,
readonly historyHref: string,
readonly commentsHref: string | null,
};
export type ArtifactIndexData = {
readonly screens: ArtifactScreenData[],
};
export type ArtifactLineData = {
readonly version: number,
readonly madeBy: string | null,
readonly steps: BreadcrumbData[],
readonly here: string,
readonly screensHref: string | null,
readonly sourceHref: string | null,
readonly bringBack: PageActionData | null,
};
export type ArtifactListFilter = 'all' | 'designs' | 'reports';
export type ArtifactListItemData = {
readonly type: string,
readonly maker: string,
readonly project: string | null,
readonly time: string,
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
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
};
export type ArtifactPageLayout = {
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactResource = {
readonly id: string,
readonly actorId: string,
readonly userId: string,
readonly number: number,
readonly type: ArtifactType,
readonly title: string,
readonly summary: string | null,
readonly projectKey: string | null,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly holdsChatFile: boolean,
readonly versions: ArtifactVersionResource[],
};
export type ArtifactScreenData = {
readonly name: string,
readonly title: string,
readonly width: number,
readonly height: number,
};
export type ArtifactScreenResource = {
readonly id: string,
readonly versionId: string,
readonly claimId: string | null,
readonly name: string,
readonly title: string,
readonly width: number,
readonly height: number,
readonly position: number,
readonly sourceDigest: string,
readonly rules: string | null,
readonly state: ScreenState,
readonly fileDigest: string | null,
readonly fileSize: number | null,
readonly leftOut: Record<string | number, any> | null,
readonly reason: string | null,
readonly tookMs: number | null,
readonly claimedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactScreensPageLayout = {
sheet: ArtifactSheetData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactSheetData = {
readonly total: number,
readonly position: number,
readonly screen: ShownScreenData | null,
readonly previousHref: string | null,
readonly nextHref: string | null,
readonly rows: ScreenRowData[],
};
export type ArtifactShowPage = {
sheet: ArtifactSheetData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactSourceData = {
readonly files: SourceFileData[],
readonly code: string | null,
readonly language: string | null,
readonly note: string | null,
readonly leftOut: string[],
};
export type ArtifactSourcePage = {
source: ArtifactSourceData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactType = 'design' | 'report';
export type ArtifactVersionPage = {
sheet: ArtifactSheetData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactVersionResource = {
readonly id: string,
readonly artifactId: string,
readonly actorId: string,
readonly number: number,
readonly change: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ArtifactResource | null,
};
export type ArtifactVersionsPage = {
versions: EditorVersionData[],
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactsIndexPage = {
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
export type CreateArtifactData = {
readonly type: ArtifactType,
readonly title: string,
readonly summary: string | null,
readonly projectKey: string | null,
};
export type KeptVersionsData = {
readonly count: number,
};
export type LeftOutReason = 'from_outside' | 'address' | 'picture' | 'unlisted' | 'attribute' | 'script' | 'use_href' | 'use_address' | 'use_symbol' | 'field_type' | 'part_content' | 'part_depth' | 'part_missing' | 'style_unreadable' | 'style_property' | 'style_function' | 'style_address' | 'shape_function' | 'shape_in_sheet';
export type NextVersionData = {
readonly basedOn: number,
readonly change: string,
};
export type NotShownReason = 'not_utf8' | 'control_character' | 'too_deep' | 'file_too_large' | 'page_too_large' | 'too_much_drawn' | 'draws_itself' | 'reads_differently';
export type PublishArtifactData = {
readonly basedOn: number,
readonly files: SentFileData[],
readonly removed: string[],
readonly change: string,
};
export type RenameArtifactData = {
readonly title: string,
readonly summary: string | null,
};
export type ScreenEntryData = {
readonly title: string,
readonly size: string,
readonly href: string,
readonly line: string | null,
};
export type ScreenFault = 'took_too_long' | 'not_checked' | 'stopped' | 'not_made';
export type ScreenFrameData = {
readonly address: string,
readonly title: string,
readonly width: number,
readonly height: number | null,
};
export type ScreenLine = 'screen.refused' | 'screen.reload' | 'screen.getting_ready' | 'screen.not_shown';
export type ScreenRowData = {
readonly title: string | null,
readonly note: string | null,
readonly screens: ScreenEntryData[],
};
export type ScreenState = 'unmade' | 'waiting' | 'writing' | 'shown' | 'not_shown';
export type ScreensNotice = {
readonly agentActorId: string,
readonly reference: string,
readonly line: string,
};
export type SentFileData = {
readonly path: string,
readonly text: string | null,
readonly edits: TextEditData[] | null,
readonly upload: string | null,
};
export type ShownScreenData = {
readonly title: string,
readonly frame: ScreenFrameData | null,
readonly line: string | null,
};
export type SourceFileData = {
readonly path: string,
readonly size: string,
readonly href: string,
readonly isShown: boolean,
};
export type TextEditData = {
readonly old: string,
readonly new: string,
};
export const createArtifactLimits = {
    "title": 200,
    "summary": 400,
    "projectKey": 100
}
export const publishArtifactLimits = {
    "change": 200
}
export const renameArtifactLimits = {
    "title": 200,
    "summary": 400
}
