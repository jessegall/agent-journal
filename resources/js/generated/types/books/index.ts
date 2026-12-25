import { Icon, MenuReferenceData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, IconStatus, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData, ReaderTitleExtensionData, ReadingLinkData, ReadingContentsData, ReadingArticleData, PageComponentData, ReadingHitGroupData, BreadcrumbData } from '../core';
export type BookChapterData = {
readonly title: string,
};
export type BookChapterResource = {
readonly id: string,
readonly bookId: string,
readonly title: string,
readonly position: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly pages: BookPageResource[],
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
export type BookListFilter = 'all';
export type BookPageReaderData = {
readonly title: string,
readonly icon?: Icon,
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
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly titleExtensions?: ReaderTitleExtensionData[],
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
export type BookPageResource = {
readonly id: string,
readonly bookId: string,
readonly chapterId: string,
readonly position: number,
readonly title: string,
readonly body: string | null,
readonly status: BookPageStatus,
readonly textVersion: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly book: BookResource | null,
readonly chapter: BookChapterResource | null,
readonly revisions: BookPageRevisionResource[],
};
export type BookPageRevisionLineData = {
readonly revision: number,
readonly actor: string,
readonly savedAt: string,
};
export type BookPageRevisionResource = {
readonly id: string,
readonly pageId: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly body: string | null,
readonly createdAt: string,
readonly root: BookPageResource | null,
};
export type BookPageScope = 'whole' | 'revisions';
export type BookPageShowPage = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookPageStatus = 'planned' | 'writing' | 'written';
export type BookReadingPageLayout = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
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
readonly chaptersWithPages: BookChapterResource[],
readonly pages: BookPageResource[],
readonly writtenPages: BookPageResource[],
};
export type BookShowPage = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BookType = 'functional_design' | 'manual' | 'research' | 'empty';
export type CreateBookData = {
readonly title: string,
readonly summary: string | null,
readonly project: string | null,
readonly type: BookType,
readonly chapters: string[],
};
export type CreateBookPageData = {
readonly title: string,
readonly body: string | null,
readonly status: BookPageStatus | null,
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
