import { Reaction, InboxResource } from '../inboxes';
import { PageComponentData } from '../core';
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
export type AddressSettingsData = {
readonly address: string,
readonly state: AddressState,
readonly changedAt: string | null,
readonly mayChange: boolean,
readonly chosen: string,
readonly choices: TunnelChoiceData[],
readonly access: TunnelAccessData | null,
};
export type AddressState = 'public' | 'not-public' | 'server-needed' | 'key-needed' | 'starting' | 'open' | 'refused' | 'stopped';
export type ChangeData = {
readonly number: number,
readonly kind: string,
readonly message: any,
readonly revision: any,
readonly writer: any,
readonly body: any,
readonly repliesTo: any,
readonly requestsAnswer: any,
readonly reaction: any,
readonly files: any,
};
export type ChangeLinkWorkData = {
readonly mayWork: boolean,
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
export type FileData = {
readonly id: string,
readonly name: string,
readonly size: number,
readonly type: string,
};
export type HeardJournal = {
readonly journalName: string,
readonly knownKinds: string[],
readonly receivedNumber: number,
};
export type IncomingMark = {
readonly sharedId: string,
readonly memberId: string,
readonly revision: number,
readonly reaction: Reaction | null,
};
export type IncomingMessage = {
readonly sharedId: string,
readonly writerId: string,
readonly body: string,
readonly revision: number,
readonly repliesTo: string | null,
readonly requestsAnswer: boolean,
readonly files: LinkFile[],
};
export type InviteJournalContentData = {
readonly title: string,
readonly address: string,
readonly isPublic: boolean,
readonly invites: JournalInviteItemData[],
readonly settingsHref: string | null,
};
export type InviteLink = {
readonly host: string,
readonly code: string,
};
export type InvitePreviewData = {
readonly journal: string,
readonly label: string,
readonly until: string,
};
export type InviteRefusal = 'used' | 'withdrawn' | 'expired';
export type JoinJournalContentData = {
readonly title: string,
};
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
export type JournalTunnelResource = {
readonly id: string,
readonly provider: TunnelProvider,
readonly name: string,
readonly server: string | null,
readonly isChosen: boolean,
readonly state: TunnelState,
readonly address: string | null,
readonly isAddressKept: boolean,
readonly changedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type LinkChangeKind = 'message.written' | 'message.deleted' | 'reaction.added' | 'reaction.removed' | 'message.read' | 'link.ended';
export type LinkChangeResource = {
readonly id: string,
readonly journalLinkId: string,
readonly number: number,
readonly kind: LinkChangeKind,
readonly messageId: string,
readonly revision: number,
readonly actorId: string | null,
readonly reaction: Reaction | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
export type LinkEnding = 'here' | 'there' | 'quiet';
export type LinkFile = {
readonly id: string,
readonly name: string,
readonly size: number,
};
export type LinkedMessageResource = {
readonly id: string,
readonly journalLinkId: string,
readonly messageId: string,
readonly sharedId: string,
readonly isOurs: boolean,
readonly revision: number,
readonly deliveredAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
export type MadeInviteData = {
readonly id: string,
readonly label: string,
readonly link: string,
readonly expiresAt: string,
readonly mayBreak: boolean,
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
export type NewLinkChange = {
readonly kind: LinkChangeKind,
readonly messageId: string,
readonly revision: number,
readonly actorId: string | null,
readonly reaction: Reaction | null,
};
export type NewLinkedMessage = {
readonly messageId: string,
readonly sharedId: string,
readonly isOurs: boolean,
readonly revision: number,
};
export type NewRemoteMember = {
readonly remoteId: string,
readonly name: string,
readonly kind: RemoteMemberKind,
};
export type PreviewAnswerData = {
readonly journal: JournalNameData,
readonly label: string,
readonly until: string,
};
export type PreviewRequestData = {
readonly code: string,
readonly speaks: number[],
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
export type TunnelAccessData = {
readonly service: string,
readonly href: string,
readonly hasServer: boolean,
readonly server: string,
readonly hasKey: boolean,
readonly keyHint: string,
readonly isRefused: boolean,
readonly picker: PageComponentData | null,
};
export type TunnelChoiceData = {
readonly value: string,
readonly label: string,
readonly href: string,
};
export type TunnelProvider = 'tunler' | 'ngrok';
export type TunnelReading = {
readonly state: TunnelState,
readonly address: string | null,
};
export type TunnelState = 'starting' | 'open' | 'refused' | 'stopped';
export type UpdateTunnelAccessData = {
readonly server: string | null,
readonly key: string | null,
};
