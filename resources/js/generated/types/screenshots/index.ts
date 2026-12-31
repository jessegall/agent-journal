import { Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageActionData, PageLinkData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type BrowserInstallCardData = {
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
export type BrowserInstallResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly state: BrowserState,
readonly createdAt: string,
readonly updatedAt: string,
};
export type BrowserState = 'asked' | 'installing' | 'installed' | 'failed';
export type Page = {
readonly name: string,
readonly content: string,
readonly width: number,
readonly height: number,
readonly networkOf: string | null,
};
export type PageReportData = {
readonly status: number,
readonly isLoading: boolean,
readonly isCut: boolean,
readonly isElementMissing: boolean,
readonly console: string[],
readonly unloaded: string[],
readonly isRefused: boolean,
readonly isTooLarge: boolean,
};
export type Picture = {
readonly name: string,
readonly png: string | null,
readonly problems: string[],
readonly pageSays: string[],
};
export type Shot = {
readonly name: string,
readonly content: string,
readonly width: number,
readonly height: number,
readonly isDark: boolean,
readonly element: string | null,
readonly networkOf: string | null,
};
