import { BreadcrumbData } from '../core';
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
export type ArtifactIndexData = {
readonly screens: ArtifactScreenData[],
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
export type ArtifactShowPage = {
heading: string,
madeBy: string | null,
frame: ScreenFrameData | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ArtifactType = 'design' | 'report';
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
export type CreateArtifactData = {
readonly type: ArtifactType,
readonly title: string,
readonly summary: string | null,
readonly projectKey: string | null,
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
export type ScreenFault = 'took_too_long' | 'not_checked' | 'stopped' | 'not_made';
export type ScreenFrameData = {
readonly address: string,
readonly title: string,
readonly width: number,
readonly height: number | null,
};
export type ScreenLine = 'screen.refused' | 'screen.reload' | 'screen.getting_ready' | 'screen.not_shown';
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
