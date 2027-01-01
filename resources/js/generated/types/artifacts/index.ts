import { PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, ReaderTitleExtensionData, BreadcrumbData, LinkDoor, DriverMarkData, ListFactsData, ShareTunnelData, EditorVersionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, OutlineEntryData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
import { RecordCommentsData } from '../comments';
export type ApproveRulesData = {
readonly version: number,
};
export type ArtifactActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ArtifactCardData = {
readonly artifactId: string,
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
visitorComments: VisitorCommentData[],
removeAllVisitorComments: PageActionData[],
comments: RecordCommentsData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactContentData = {
readonly id: string,
readonly number: number,
readonly type: string,
readonly title: string,
readonly version: number,
readonly newestVersion: number,
readonly files: ContentFileData[],
readonly screens: ContentScreenData[],
readonly designSystem?: DrawnSystemData | string,
readonly note?: string,
readonly textsOfFiles?: FileTextData[],
};
export type ArtifactFileRemovalResource = {
readonly id: string,
readonly digest: string,
readonly notBefore: string,
readonly createdAt: string,
readonly updatedAt: string,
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
export type ArtifactFileType = 'index' | 'style' | 'screen' | 'part' | 'data' | 'font' | 'rules' | 'tokens' | 'bundle' | 'guide' | 'preview' | 'page' | 'extra' | 'finished';
export type ArtifactHeadData = {
readonly title: string,
readonly contextMenu: MenuReferenceData | null,
readonly newest: number,
readonly newestHref: string,
readonly historyHref: string,
readonly share: PageActionData,
readonly commentsHref: string | null,
readonly isSystem: boolean,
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
export type ArtifactLinkEndData = {
readonly isEnded: boolean,
readonly generation: number,
};
export type ArtifactLinkLeaseResource = {
readonly id: string,
readonly leasedUntil: undefined | null,
readonly origin: string | null,
readonly door: LinkDoor | null,
readonly writerRules: string | null,
readonly viewerBuild: string | null,
readonly revision: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly oldestSafeCopy: number,
readonly oldestSafePlay: number,
};
export type ArtifactLinkReceiptData = {
readonly operationId: string,
readonly generation: number,
readonly origin: string,
readonly expiresAt: string | null,
readonly asksPassword: boolean,
};
export type ArtifactLinkResource = {
readonly artifactId: string,
readonly releaseId: string | null,
readonly issuerActorId: string,
readonly operationId: string,
readonly secretDigest: string | null,
readonly generation: number,
readonly issuedAt: string,
readonly expiresAt: undefined | null,
readonly endedAt: undefined | null,
readonly endReason: LinkEndReason | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly neverEnds: boolean,
readonly passwordDigest: string | null,
readonly secretReference: string | null,
readonly commentsOpen: boolean,
readonly plays: boolean,
};
export type ArtifactLinkStateData = {
readonly version: number,
readonly origin: string,
readonly endsAt: string | null,
readonly sharedBy: string,
readonly isTemporary: boolean,
readonly isPaused: boolean,
readonly asksPassword: boolean,
readonly canBeShown: boolean,
readonly takesComments: boolean,
readonly plays: boolean,
readonly canPlay: boolean,
readonly isPreviewed: boolean,
readonly releaseId: string,
};
export type ArtifactListFilter = 'all' | 'designs' | 'reports' | 'systems';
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
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type ArtifactPageLayout = {
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactPlayTicketResource = {
readonly id: string,
readonly playingId: string,
readonly digest: string,
readonly type: PlayTicketType,
readonly journalOrigin: string,
readonly doorOrigin: string,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactPlayingResource = {
readonly id: string,
readonly versionId: string,
readonly claimId: string | null,
readonly state: ScreenState,
readonly rules: string | null,
readonly fileDigest: string | null,
readonly fileSize: number | null,
readonly reason: string | null,
readonly claimedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactPreviewData = {
readonly title: string,
readonly frame: ScreenFrameData | null,
readonly line: string | null,
readonly href: string,
readonly inProgress: string | null,
};
export type ArtifactPreviewPageData = {
readonly total: number,
readonly screens: ArtifactPreviewData[],
};
export type ArtifactPreviewsPropsData = {
artifactPreviews?: Record<string, ArtifactPreviewPageData | null>,
};
export type ArtifactReleaseResource = {
readonly id: string,
readonly artifactId: string,
readonly reviewerActorId: string,
readonly pendingArtifactId: string | null,
readonly previewerActorId: string | null,
readonly version: number,
readonly origin: string,
readonly door: LinkDoor,
readonly title: string,
readonly type: ArtifactType,
readonly writerRules: string,
readonly state: ReleaseState,
readonly reviewDeadline: string,
readonly manifestHash: string | null,
readonly bytes: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly fault: ReleaseFault | null,
readonly holdsSystem: boolean,
readonly privateRules: string | null,
readonly safeCopyNumber: number,
readonly playLength: number | null,
readonly playDigest: string | null,
readonly safePlayNumber: number,
readonly previewDigest: string | null,
readonly previewEndsAt: undefined | null,
readonly previewedAt: undefined | null,
readonly isPending: string | null,
};
export type ArtifactReleaseScreenResource = {
readonly id: string,
readonly releaseId: string,
readonly position: number,
readonly caption: string,
readonly width: number,
readonly height: number,
readonly length: number,
readonly digest: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactResource = {
readonly id: string,
readonly actorId: string,
readonly userId: string,
readonly systemArtifactId: string | null,
readonly inProgressActorId: string | null,
readonly number: number,
readonly type: ArtifactType,
readonly title: string,
readonly summary: string | null,
readonly projectKey: string | null,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly holdsChatFile: boolean,
readonly systemVersion: number | null,
readonly inProgressScreens: string[],
readonly inProgressUntil: undefined | null,
readonly versions: ArtifactVersionResource[] | null,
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
readonly timesGivenBack: number,
};
export type ArtifactScreensPageLayout = {
sheet: ArtifactSheetData,
play: PlayData | null,
playBlocked: string | null,
systemHead: SystemHeadData | null,
system: SystemOverviewData | null,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactShareActionsData = {
readonly version: number,
readonly prepare: PageActionData,
readonly turnOn: PageActionData,
readonly issueHref: string,
readonly endHref: string,
readonly showHref: string,
readonly comments: PageActionData,
readonly plays: PageActionData,
readonly previewHref: string,
};
export type ArtifactShareData = {
readonly address: string | null,
readonly tunnels: ShareTunnelData[],
readonly restriction: string | null,
readonly setUpHref: string | null,
readonly newest: number,
readonly sharing: ArtifactSharingData | null,
readonly actions: ArtifactShareActionsData | null,
readonly copy: ReleaseReviewData | null,
readonly followed: string[],
readonly drawn: number,
readonly total: number,
readonly goesOut: string | null,
readonly screenNames: string[],
readonly fileNames: string[],
readonly canPlay: boolean,
readonly inProgress: ShareInProgressData | null,
};
export type ArtifactSharingData = {
readonly address: string | null,
readonly link: ArtifactLinkStateData | null,
readonly generation: number,
readonly limitResetsAt: string | null,
readonly isEndedByUpdate: boolean,
readonly isOff: boolean,
readonly canTurnOn: boolean,
readonly offReason: string | null,
readonly tunnelAllowance: string | null,
};
export type ArtifactSheetData = {
readonly total: number,
readonly position: number,
readonly screen: ShownScreenData | null,
readonly previousHref: string | null,
readonly nextHref: string | null,
readonly rows: ScreenRowData[],
readonly allScreensHref: string | null,
readonly inProgress: string | null,
readonly playFinishedAt: string | null,
};
export type ArtifactShowPage = {
sheet: ArtifactSheetData,
play: PlayData | null,
playBlocked: string | null,
systemHead: SystemHeadData | null,
system: SystemOverviewData | null,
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
export type ArtifactSystemChoiceResource = {
readonly id: string,
readonly artifactId: string,
readonly scope: string,
readonly version: number,
readonly chosenBy: string,
readonly rulesVersion: number | null,
readonly rulesBy: string | null,
readonly rulesAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactTieData = {
readonly version: number,
};
export type ArtifactType = 'design' | 'report' | 'system';
export type ArtifactVersionPage = {
sheet: ArtifactSheetData,
play: PlayData | null,
playBlocked: string | null,
systemHead: SystemHeadData | null,
system: SystemOverviewData | null,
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
readonly systemArtifactId: string | null,
readonly number: number,
readonly change: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly systemVersion: number | null,
readonly isInteractive: boolean | null,
readonly isInProgress: boolean,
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
export type ArtifactVisitorCommentResource = {
readonly id: string,
readonly artifactId: string,
readonly version: number,
readonly name: string,
readonly body: string,
readonly noticedAt: undefined | null,
readonly handledAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactVisitorResource = {
readonly id: string,
readonly artifactId: string,
readonly inboxId: string,
readonly actorId: string,
readonly name: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ArtifactsIndexPage = {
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
export type BrokenScreensData = {
readonly agentActorId: string,
readonly screens: string[],
};
export type ChooseSystemData = {
readonly system: string | null,
};
export type ContentFileData = {
readonly path: string,
readonly bytes: number,
};
export type ContentScreenData = {
readonly name: string,
readonly state: string,
readonly reason?: string,
};
export type CreateArtifactData = {
readonly type: ArtifactType,
readonly title: string,
readonly summary: string | null,
readonly projectKey: string | null,
};
export type DesignSystemListFilter = 'all';
export type DesignSystemNewPage = {
canSetDefault: boolean,
checkHref: string,
createHref: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DrawingPart = 'drawing' | 'pane';
export type DrawnSystemData = {
readonly id: string,
readonly version: number,
readonly title?: string,
};
export type FileTextData = {
readonly path: string,
readonly textOfFile?: string,
readonly notShown?: string,
};
export type FoundComponentData = {
readonly name: string,
readonly use: string | null,
readonly classes: string[],
readonly files: string[],
};
export type KeptVersionsData = {
readonly count: number,
};
export type LeftOutReason = 'from_outside' | 'address' | 'picture' | 'unlisted' | 'attribute' | 'script' | 'use_href' | 'use_address' | 'use_symbol' | 'field_type' | 'part_content' | 'part_depth' | 'part_missing' | 'style_unreadable' | 'style_property' | 'style_function' | 'style_address' | 'shape_function' | 'shape_in_sheet' | 'circle';
export type LinkEndReason = 'ended' | 'expired' | 'address-left' | 'account-gone' | 'updated';
export type LinkIssue = {
readonly releaseId: string,
readonly manifestHash: string,
readonly secretDigest: string,
readonly lifetime: LinkLifetime,
readonly generation: number,
readonly operationId: string,
readonly passwordDigest: string | null,
readonly secret: string | null,
readonly plays: boolean,
};
export type LinkLifetime = 0 | 1 | 7 | 30 | 90;
export type NextVersionData = {
readonly basedOn: number,
readonly change: string,
};
export type NotShownReason = 'not_utf8' | 'control_character' | 'too_deep' | 'file_too_large' | 'page_too_large' | 'too_much_drawn' | 'draws_itself' | 'too_many_pieces' | 'reads_differently';
export type PlayAskData = {
readonly ticket: string | null,
readonly line: string | null,
};
export type PlayData = {
readonly askHref: string,
readonly doorAddress: string,
readonly screens: PlayLinkData[],
readonly followHref: string,
};
export type PlayFollowData = {
readonly play: PlayData | null,
readonly version: number,
};
export type PlayLinkData = {
readonly name: string,
readonly href: string,
};
export type PlayTicketType = 'page' | 'frame';
export type PreviewKey = {
readonly digest: string,
};
export type PublishArtifactData = {
readonly basedOn: number,
readonly files: SentFileData[],
readonly removed: string[],
readonly change: string,
readonly inProgress: string[],
};
export type ReleaseFault = 'screen_not_shown' | 'not_certain' | 'too_large' | 'not_made' | 'no_room';
export type ReleaseManifestData = {
readonly manifestHash: string,
};
export type ReleasePlay = {
readonly length: number,
readonly digest: string,
};
export type ReleaseReviewData = {
readonly id: string,
readonly version: number,
readonly origin: string,
readonly isMine: boolean,
readonly state: ReleaseState,
readonly fault: string | null,
readonly manifest: string | null,
readonly discard: PageActionData,
readonly isPreviewed: boolean,
};
export type ReleaseState = 'preparing' | 'ready' | 'failed';
export type ReleaseWordData = {
readonly where: string,
readonly words: string,
};
export type RenameArtifactData = {
readonly title: string,
readonly summary: string | null,
};
export type RuleLineData = {
readonly text: string,
readonly type: string,
readonly change: string | null,
};
export type RulesFault = 'not_utf8' | 'too_large' | 'too_many_lines' | 'hidden';
export type ScreenFault = 'took_too_long' | 'not_checked' | 'stopped' | 'kept_failing' | 'not_made';
export type ScreenFrameData = {
readonly address: string,
readonly title: string,
readonly width: number,
readonly height: number | null,
readonly waitingLine?: string | null,
};
export type ScreenLine = 'screen.refused' | 'screen.reload' | 'screen.getting_ready' | 'screen.not_shown' | 'screen.busy' | 'screen.gone';
export type ScreenRowData = {
readonly title: string | null,
readonly note: string | null,
readonly screens: ArtifactPreviewData[],
};
export type ScreenState = 'unmade' | 'waiting' | 'writing' | 'shown' | 'not_shown';
export type ScreensNotice = {
readonly agentActorId: string,
readonly reference: string,
readonly line: string,
};
export type ScreensStanding = {
readonly number: number,
readonly version: number,
readonly isPending: boolean,
readonly broken: undefined[],
readonly short: undefined[],
};
export type SentFileData = {
readonly path: string,
readonly text: string | null,
readonly edits: TextEditData[] | null,
readonly upload: string | null,
};
export type ShareInProgressData = {
readonly line: string,
readonly finishedVersion: number | null,
readonly shareFinished: PageActionData | null,
};
export type SheetColourData = {
readonly name: string,
readonly usage: string | null,
readonly values: Record<string, string>,
};
export type SheetComponentData = {
readonly group: string | null,
readonly summary: string | null,
readonly hasPreview: boolean,
readonly digest: string,
};
export type SheetShadowData = {
readonly name: string,
readonly values: Record<string, string>,
};
export type ShownScreenData = {
readonly title: string,
readonly frame: ScreenFrameData | null,
readonly line: string | null,
readonly tryAgain: PageActionData | null,
readonly inProgress: string | null,
};
export type SourceFileData = {
readonly path: string,
readonly size: string,
readonly href: string,
readonly isShown: boolean,
};
export type SystemActionData = {
readonly label: string,
readonly href: string,
readonly version: number,
readonly note: string | null,
};
export type SystemAnswerData = {
readonly id: string,
readonly title: string,
readonly version: number,
readonly countsBecause: string,
readonly from?: string,
readonly values?: Record<string, Record<string, string> | string>,
readonly valuesNotGiven?: number,
readonly components?: string[],
readonly rulesNote?: string,
readonly rules: string,
};
export type SystemCardData = {
readonly name: string,
readonly href: string,
readonly summary: string | null,
readonly frame: ScreenFrameData | null,
readonly line: string | null,
};
export type SystemChangesData = {
readonly title: string,
readonly summary: string,
readonly count: number,
readonly colours: SystemColourChangeData[],
readonly components: SystemFactData[],
readonly lines: RuleLineData[],
};
export type SystemChoiceData = {
readonly value: string,
readonly options: SystemOptionData[],
readonly save: string,
readonly newHref: string,
};
export type SystemColourChangeData = {
readonly name: string,
readonly before: string,
readonly after: string,
};
export type SystemColourData = {
readonly name: string,
readonly look: string,
readonly usage: string | null,
readonly values: (string | null)[],
};
export type SystemColourGroupData = {
readonly name: string,
readonly colours: SystemColourData[],
};
export type SystemComponentData = {
readonly name: string,
readonly summary: string | null,
readonly group: string,
readonly groupCount: number,
readonly allHref: string,
readonly total: number,
readonly siblings: SystemSiblingData[],
readonly frames: SystemThemeFrameData[],
readonly sections: SystemTextData[],
};
export type SystemComponentListData = {
readonly components: number,
readonly groups: Record<string, string[]>,
};
export type SystemComponentPage = {
detail: SystemComponentData,
systemHead: SystemHeadData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemComponentsPage = {
listing: SystemListingData,
systemHead: SystemHeadData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemDigestData = {
readonly values: Record<string, Record<string, string> | string>,
readonly valuesNotGiven: number,
readonly components: string[],
};
export type SystemFactData = {
readonly label: string,
readonly value: string | null,
readonly isGood: boolean,
};
export type SystemFontData = {
readonly name: string,
readonly family: string,
readonly stack: string,
readonly hasFile: boolean,
};
export type SystemFoundData = {
readonly components: FoundComponentData[],
readonly moreComponents: number,
readonly rules: string[],
readonly moreRules: number,
readonly values: Record<string, any>,
readonly moreValues: number,
};
export type SystemGroupData = {
readonly name: string,
readonly count: number,
readonly href: string,
readonly isOpen: boolean,
};
export type SystemHeadData = {
readonly tabs: SystemTabData[],
readonly versionLine: string,
};
export type SystemListingData = {
readonly themes: SystemThemeData[],
readonly total: number,
readonly groups: SystemGroupData[],
readonly sections: SystemSectionData[],
readonly group: string | null,
readonly search: string | null,
};
export type SystemLookData = {
readonly id: string,
readonly ground: string,
readonly ink: string,
readonly drawings: SystemCardData[],
readonly strip: string[],
};
export type SystemMeasureData = {
readonly name: string,
readonly value: string | null,
};
export type SystemOptionData = {
readonly value: string,
readonly label: string,
};
export type SystemOverviewData = {
readonly name: string,
readonly tagline: string | null,
readonly looks: SystemLookData[],
readonly tiles: SystemTileData[],
readonly samples: SystemTileData[],
readonly type: SystemTypeData | null,
readonly shape: SystemShapeData | null,
readonly uses: SystemFactData[],
readonly contents: SystemFactData[],
};
export type SystemPartData = {
readonly name: string,
readonly group: string | null,
readonly summary: string | null,
readonly lead: string,
readonly classes: string[],
readonly allClasses: string[],
readonly files: string[],
};
export type SystemPartsData = {
readonly parts: SystemPartData[],
readonly values: Record<string, Record<string, string> | string>,
readonly valuesNotGiven: number,
readonly rules: SystemRuleData[],
readonly rulesText: string | null,
};
export type SystemRuleData = {
readonly under: string | null,
readonly text: string,
};
export type SystemRulesData = {
readonly html: string | null,
readonly outline: OutlineEntryData[],
};
export type SystemRulesPage = {
rules: SystemRulesData,
standing: SystemStandingData,
systemHead: SystemHeadData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemSectionData = {
readonly name: string,
readonly count: number,
readonly moreHref: string | null,
readonly cards: SystemCardData[],
};
export type SystemShapeData = {
readonly corners: SystemMeasureData[],
readonly spaces: SystemMeasureData[],
readonly shadows: SystemMeasureData[],
readonly sizes: SystemMeasureData[],
};
export type SystemSheetData = {
readonly themes: string[],
readonly colours: SheetColourData[],
readonly families: Record<string, string>,
readonly hasFontFile: boolean,
readonly styles: SystemStepData[],
readonly radius: SystemMeasureData[],
readonly spacing: SystemMeasureData[],
readonly shadows: SheetShadowData[],
readonly sizes: SystemMeasureData[],
readonly components: Record<string, SheetComponentData>,
readonly tagline: string | null,
readonly rules: string | null,
readonly rulesHtml: string | null,
readonly outline: OutlineEntryData[],
readonly rulesLines: number,
readonly rulesTaken: boolean,
};
export type SystemSiblingData = {
readonly name: string,
readonly href: string,
readonly isOpen: boolean,
};
export type SystemSource = 'named' | 'project' | 'journal';
export type SystemStandingData = {
readonly state: string | null,
readonly notice: string | null,
readonly action: SystemActionData | null,
readonly asks: boolean,
readonly changes: SystemChangesData | null,
};
export type SystemStepData = {
readonly name: string,
readonly size: string,
readonly weight: number,
readonly isMono: boolean,
readonly sample: string | null,
};
export type SystemStylesData = {
readonly themes: SystemThemeData[],
readonly groups: SystemColourGroupData[],
readonly type: SystemTypeData | null,
readonly shape: SystemShapeData | null,
};
export type SystemStylesPage = {
styles: SystemStylesData,
systemHead: SystemHeadData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemTabData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly isOpen: boolean,
readonly asks: boolean,
};
export type SystemTabPageLayout = {
systemHead: SystemHeadData,
heading: string,
head: ArtifactHeadData,
titleExtensions: ReaderTitleExtensionData[],
line: ArtifactLineData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemTextData = {
readonly title: string,
readonly html: string,
readonly rows: number,
};
export type SystemThemeData = {
readonly id: string,
readonly label: string,
readonly ground: string,
readonly ink: string,
};
export type SystemThemeFrameData = {
readonly id: string,
readonly label: string,
readonly frame: ScreenFrameData | null,
readonly line: string | null,
};
export type SystemTileData = {
readonly name: string,
readonly ground: string,
readonly ink: string,
};
export type SystemTypeData = {
readonly fonts: SystemFontData[],
readonly weights: number[],
readonly steps: SystemStepData[],
};
export type TextEditData = {
readonly old: string,
readonly new: string,
};
export type TokensFault = 'too_large' | 'too_many_groups' | 'too_many_themes';
export type UseSystemVersionData = {
readonly version: number,
};
export type VersionInteractionsData = {
readonly isInteractive: boolean,
};
export type VisitorCommentData = {
readonly id: string,
readonly name: string,
readonly body: string,
readonly version: number,
readonly sentAt: string,
readonly send: PageActionData | null,
readonly isSent: boolean,
readonly remove: PageActionData,
};
export type ZipLineData = {
readonly title: string,
readonly detail: string,
readonly note: string | null,
};
export type ZipReportData = {
readonly fileName: string,
readonly files: number,
readonly size: string,
readonly title: string,
readonly wrong: ZipLineData[],
readonly leftOut: ZipLineData[],
readonly good: ZipLineData[],
};
export const chooseSystemLimits = {
    "system": 26
}
export const createArtifactLimits = {
    "title": 200,
    "summary": 400,
    "projectKey": 100
}
export const publishArtifactLimits = {
    "change": 200,
    "inProgress": 200
}
export const renameArtifactLimits = {
    "title": 200,
    "summary": 400
}
