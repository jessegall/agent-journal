import { PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, DriverMarkData, ListFactsData, BreadcrumbData, ReaderAdditionData, ReadingLinkData, ReadingContentsData, ReadingArticleData, ReadingHitGroupData, EditorTextData, EditorFieldsData, EditorAddressData, EditorVersionData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, BadgeData, OutlineEntryData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, ListPagePagerData, CreationOptionData, ReceiverGroupData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type BookActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type BookCardData = {
readonly summary: string | null,
readonly pages: BookCardPageData[],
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
export type BookCardPageData = {
readonly title: string,
readonly href: string,
readonly label: string,
};
export type BookChapterData = {
readonly title: string,
};
export type BookChapterResource = {
readonly id: string,
readonly bookId: string,
readonly deleterId: string | null,
readonly title: string,
readonly position: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly deletedAt: string | null,
readonly pages: BookPageResource[],
readonly pagesDeletedWithIt: BookPageResource[],
readonly pagesFromLast: BookPageResource[],
readonly pagesInOrder: BookPageResource[],
readonly root: BookResource | null,
};
export type BookContentsChapterData = {
readonly id: string,
readonly title: string,
readonly pages: BookContentsPageData[],
};
export type BookContentsData = {
readonly id: string,
readonly number: number,
readonly title: string,
readonly summary: string | null,
readonly chapters: BookContentsChapterData[],
};
export type BookContentsPageData = {
readonly id: string,
readonly title: string,
readonly status: BookPageStatus,
readonly line: string | null,
};
export type BookCoverChapterData = {
readonly id: string,
readonly title: string,
readonly pages: BookCoverPageData[],
};
export type BookCoverPageData = {
readonly title: string,
readonly href: string,
readonly status: BookPageStatus,
readonly line: string | null,
readonly news: string | null,
};
export type BookFactsData = {
readonly id: string,
readonly href: string,
readonly title: string,
readonly summary: string | null,
readonly pageCount: number,
readonly writtenCount: number,
readonly project: string | null,
readonly writer: BookWriterData,
readonly changedAt: string,
readonly menu: MenuReferenceData,
};
export type BookListFilter = 'all';
export type BookListItemData = {
readonly book: BookFactsData,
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
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type BookNewPage = {
title: string,
newBook: NewBookData,
writerProject?: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageCommentsPage = {
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageDeletionData = {
readonly name: string,
readonly time: string,
readonly putBackHref: string,
readonly nearPages: BookCoverPageData[],
};
export type BookPageEditPage = {
text: EditorTextData,
textFields: EditorFieldsData,
textAddress: EditorAddressData,
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageHistoryPage = {
versions: EditorVersionData[],
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageLayout = {
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageNewsData = {
readonly label: string,
readonly blocks: number[],
readonly sectionCount: number,
};
export type BookPagePanel = 'comments' | 'history' | 'edit';
export type BookPagePanelLayout = {
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageReaderData = {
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
export type BookPageReadingData = {
readonly id: string,
readonly bookId: string,
readonly chapter: string,
readonly title: string,
readonly status: BookPageStatus,
readonly revision: number,
readonly text: string | null,
readonly revisions: BookPageRevisionLineData[],
};
export type BookPageReadingResource = {
readonly id: string,
readonly pageId: string,
readonly actorId: string,
readonly body: string | null,
readonly textVersion: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: BookPageResource | null,
};
export type BookPageResource = {
readonly id: string,
readonly bookId: string,
readonly chapterId: string,
readonly deleterId: string | null,
readonly position: number,
readonly title: string,
readonly body: string | null,
readonly status: BookPageStatus,
readonly textVersion: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly deletedAt: string | null,
readonly book: BookResource | null,
readonly chapter: BookChapterResource | null,
readonly readings: BookPageReadingResource[],
readonly revisions: BookPageRevisionResource[],
};
export type BookPageRevisionLineData = {
readonly revision: number,
readonly actor: string,
readonly savedAt: string,
};
export type BookPageRevisionPage = {
versions: EditorVersionData[],
text: EditorTextData,
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageRevisionResource = {
readonly id: string,
readonly pageId: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly body: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: BookPageResource | null,
};
export type BookPageScope = 'whole' | 'revisions';
export type BookPageShowPage = {
pageState: BookPageStateData,
recordComments: ReaderAdditionData,
editedContents?: EditedContentsData,
deletedEntries?: DeletedEntriesData,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageStateData = {
readonly status: BookPageStatus,
readonly writer: BookWriterData,
readonly menu: MenuReferenceData,
readonly bookTitle: string,
readonly bookHref: string,
readonly panel: BookPagePanel | null,
readonly deletion: BookPageDeletionData | null,
readonly writerChat: WriterChatData | null,
readonly news: BookPageNewsData | null,
readonly nextNewHref: string | null,
readonly readHref: string,
readonly href: string,
readonly commentsHref: string | null,
readonly historyHref: string,
readonly editHref: string,
};
export type BookPageStatus = 'planned' | 'writing' | 'written';
export type BookProgressData = {
readonly lastReadHref: string | null,
readonly newCount: number,
readonly firstNewHref: string | null,
};
export type BookReadingPageLayout = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookResource = {
readonly id: string,
readonly actorId: string,
readonly projectId: string | null,
readonly number: number,
readonly title: string,
readonly summary: string | null,
readonly type: BookType,
readonly createdAt: string,
readonly updatedAt: string,
readonly chapters: BookChapterResource[],
readonly chaptersFromLast: BookChapterResource[],
readonly chaptersInOrder: BookChapterResource[],
readonly chaptersWithDeleted: BookChapterResource[],
readonly pages: BookPageResource[],
readonly pagesInWriting: BookPageResource[],
readonly pagesWithDeleted: BookPageResource[],
readonly writtenPages: BookPageResource[],
};
export type BookShowPage = {
facts: BookFactsData,
typeLabel: string | null,
chapters: BookCoverChapterData[],
outline: OutlineEntryData[],
progress: BookProgressData,
writerChat: WriterChatData | null,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookType = 'functional_design' | 'manual' | 'research' | 'empty';
export type BookTypeData = {
readonly type: BookType,
readonly title: string,
readonly line: string,
readonly icon: Icon,
readonly href: string,
readonly chapters: string[],
};
export type BookWriterData = {
readonly name: string,
readonly mark: DriverMarkData | null,
readonly isWriting: boolean,
};
export type BooksIndexPage = {
types: BookTypeData[],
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
export type CreateBookData = {
readonly title: string,
readonly summary: string | null,
readonly project: string | null,
readonly type: BookType,
readonly chapters: string[],
readonly writer: string | null,
};
export type CreateBookPageData = {
readonly title: string,
readonly body: string | null,
readonly status: BookPageStatus | null,
};
export type DeletedEntriesData = {
readonly entries: DeletedEntryData[],
readonly pager: ListPagePagerData,
};
export type DeletedEntryData = {
readonly id: string,
readonly title: string,
readonly detail: string,
readonly name: string,
readonly time: string,
readonly putBackHref: string,
};
export type EditedContentsData = {
readonly chapters: EditedEntryData[],
readonly deletedCount: number,
readonly addChapterHref: string,
};
export type EditedEntryData = {
readonly id: string,
readonly title: string,
readonly renameHref: string,
readonly moveHref: string,
readonly delete: PageActionData,
readonly addPageHref: string,
readonly pages: EditedEntryData[],
};
export type NewBookData = {
readonly type: BookType,
readonly types: BookTypeData[],
readonly projects: CreationOptionData[],
readonly writers: ReceiverGroupData[],
readonly writer: string,
readonly createHref: string,
};
export type PageQuestionData = {
readonly writerChat: WriterChatData,
readonly pageTitle: string,
readonly component: PageComponentData,
};
export type ReadBookPageData = {
readonly revision: number | null,
readonly scope: BookPageScope,
};
export type SavedBookPage = {
readonly id: string,
readonly status: BookPageStatus,
readonly revision: number,
};
export type UpdateBookData = {
readonly title?: string,
readonly summary?: string,
readonly type?: BookType,
};
export type UpdateBookPageData = {
readonly title?: string,
readonly body?: string,
readonly status?: BookPageStatus,
readonly textVersion?: number,
};
export type WriterChatData = {
readonly inboxId: string,
readonly name: string,
readonly mark: DriverMarkData | null,
};
export const bookChapterLimits = {
    "title": 200
}
export const createBookLimits = {
    "title": 200,
    "summary": 400,
    "project": 191,
    "chapters": 100,
    "writer": 191
}
export const createBookPageLimits = {
    "title": 200
}
export const updateBookLimits = {
    "title": 200,
    "summary": 400
}
export const updateBookPageLimits = {
    "title": 200
}
