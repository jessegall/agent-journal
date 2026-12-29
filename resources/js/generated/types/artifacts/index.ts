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
export type ArtifactFileType = 'index' | 'style' | 'screen' | 'part' | 'data' | 'font';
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
export type NextVersionData = {
readonly basedOn: number,
readonly change: string,
};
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
