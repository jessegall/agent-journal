import { InboxResource } from '../inboxes';
export type AcceptAnswerData = {
readonly link: string,
readonly journal: JournalNameData,
readonly members: MemberData[],
readonly label: string,
readonly speaks: number[],
readonly knows: any[],
};
export type AcceptRequestData = {
readonly code: string,
readonly key: string,
readonly journal: JournalNameData,
readonly members: MemberData[],
readonly knows: any[],
readonly speaks: number[],
};
export type ChangeData = {
readonly number: number,
readonly kind: string,
};
export type ChatHost = {
readonly owner: undefined,
readonly members: undefined[],
};
export type CreateJournalInviteData = {
readonly label: string,
};
export type ExchangeData = {
readonly journal: JournalNameData,
readonly members: MemberData[],
readonly speaks: number[],
readonly knows: any[],
readonly received: number,
readonly changes: ChangeData[],
readonly more: boolean,
};
export type HeardJournal = {
readonly journalName: string,
readonly knownKinds: string[],
readonly receivedNumber: number,
};
export type InviteLink = {
readonly host: string,
readonly code: string,
};
export type InviteRefusal = 'used' | 'withdrawn' | 'expired';
export type JoinJournalData = {
readonly link: string,
};
export type JoinRefusal = 'used' | 'withdrawn' | 'expired' | 'not_found' | 'not_public' | 'not_accepted' | 'newer_version' | 'not_reached';
export type JoinedHost = {
readonly hostLinkId: string,
readonly journalName: string,
readonly knownKinds: string[],
};
export type JournalInviteItemData = {
readonly id: string,
readonly label: string,
readonly expiresAt: string,
readonly closed: InviteRefusal | null,
};
export type JournalInviteListFilter = 'open' | 'all';
export type JournalInviteResource = {
readonly id: string,
readonly actorId: string,
readonly journalLinkId: string | null,
readonly label: string,
readonly expiresAt: string,
readonly withdrawnAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly journalLink: JournalLinkResource | null,
};
export type JournalLinkResource = {
readonly id: string,
readonly inboxId: string | null,
readonly actorId: string,
readonly role: JournalLinkRole,
readonly state: JournalLinkState,
readonly journalName: string,
readonly address: string | null,
readonly hostLinkId: string | null,
readonly knownKinds: string[],
readonly lastNumber: number,
readonly deliveredNumber: number,
readonly receivedNumber: number,
readonly failedTries: number,
readonly mayWork: boolean,
readonly heardAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly inbox: InboxResource | null,
readonly members: RemoteMemberResource[] | null,
};
export type JournalLinkRole = 'host' | 'guest';
export type JournalLinkState = 'joining' | 'active' | 'away' | 'ended';
export type JournalNameData = {
readonly name: string,
};
export type MadeInviteData = {
readonly id: string,
readonly label: string,
readonly link: string,
readonly expiresAt: string,
};
export type MemberData = {
readonly id: string,
readonly name: string,
readonly kind: string,
};
export type NewGuestLink = {
readonly address: string,
readonly journalName: string,
readonly codeDigest: string,
readonly keyReference: string,
};
export type NewHostLink = {
readonly journalName: string,
readonly keyDigest: string,
readonly knownKinds: string[],
};
export type NewInvite = {
readonly label: string,
readonly codeDigest: string,
readonly expiresAt: string,
};
export type NewRemoteMember = {
readonly remoteId: string,
readonly name: string,
readonly kind: RemoteMemberKind,
};
export type RemoteMemberKind = 'user' | 'agent';
export type RemoteMemberResource = {
readonly id: string,
readonly actorId: string,
readonly journalLinkId: string,
readonly remoteId: string,
readonly name: string,
readonly kind: RemoteMemberKind,
readonly leftAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
