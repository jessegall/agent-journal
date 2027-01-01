import { StateTone, PageActionData, PageComponentData, SignInOrigin, SignInDetails, Icon, SignInFormData, SettingGroupData, SectionLinkGroupData, SettingSearchSectionData, PagePanelData, BreadcrumbData } from '../core';
import { Reaction } from '../inboxes';
export type AcceptRequestData = {
readonly code: string,
readonly key: string,
readonly journal: JournalNameData,
readonly members: MemberData[],
readonly knows: any[],
readonly speaks: number[],
};
export type AcceptResponseData = {
readonly link: string,
readonly journal: JournalNameData,
readonly members: MemberData[],
readonly label: string,
readonly speaks: number[],
readonly knows: any[],
};
export type AddressQuestionData = {
readonly title: string,
readonly endsLabel: string,
readonly ends: AddressedChatData[],
readonly stays: AddressedChatData[],
readonly confirm: string,
readonly oldAddress: string | null,
readonly newAddress: string | null,
};
export type AddressStatus = 'on' | 'off' | 'starting' | 'failed' | 'needs-user';
export type AddressUsage = {
readonly hosted: AddressedChatData[],
readonly invites: AddressedChatData[],
readonly joined: AddressedChatData[],
readonly hostedCount: number,
readonly endsAt: string | null,
readonly inviteCount: number,
readonly machines: AddressedChatData | null,
readonly mark: string,
readonly isOwnAddress: boolean,
readonly links: AddressedChatData | null,
};
export type AddressUseData = {
readonly name: string,
readonly line: string,
readonly state: string,
readonly tone: StateTone,
readonly endsAt: string | null,
};
export type AddressedChatData = {
readonly name: string,
readonly journal: string | null,
};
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
readonly isWorkAllowed: boolean,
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
export type FoundSignInData = {
readonly line: string,
readonly answers: Record<string, string>,
readonly use: PageActionData,
};
export type GuestInvitationData = {
readonly inboxId: string,
readonly inviterActorId: string,
readonly handle: string,
readonly inviteDigest: string,
readonly operationId: string,
readonly minutes: number,
readonly withEarlier: boolean,
readonly host: string,
readonly door: string,
readonly chatSlot: number,
readonly journalSlot: number,
};
export type GuestLeaseResource = {
readonly id: string,
};
export type GuestLineResource = {
readonly id: string,
};
export type GuestLinkReceiptData = {
readonly operationId: string,
readonly handle: string,
readonly origin: string,
readonly minutes: number,
};
export type GuestLinkResource = {
readonly id: string,
};
export type GuestListData = {
readonly guests: GuestRowData[],
readonly canEnd: boolean,
readonly notices: string[],
};
export type GuestMomentData = {
readonly name: string,
readonly line: string,
readonly component: PageComponentData,
readonly about: string,
readonly label: string,
};
export type GuestRequestResource = {
readonly id: string,
};
export type GuestRequestState = 'waiting' | 'joined' | 'refused' | 'done';
export type GuestRequestType = 'join' | 'leave' | 'presence';
export type GuestResource = {
readonly id: string,
};
export type GuestRowData = {
readonly id: string,
readonly name: string,
readonly isJoined: boolean,
readonly isOnline: boolean,
readonly role: string,
readonly until: string,
readonly end: PageActionData,
};
export type GuestShareData = {
readonly createHref: string,
readonly guests: GuestRowData[],
readonly places: number,
readonly isTunnel: boolean,
readonly address: string | null,
readonly agentName: string | null,
readonly setUpHref: string | null,
readonly restriction: string | null,
};
export type GuestVisitData = {
readonly sessionDigest: string,
readonly guestActorId: string,
readonly afterNumber: number,
readonly joinedNumber: number,
readonly agentName: string | null,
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
readonly needsReply: boolean,
readonly files: LinkFile[],
};
export type InviteJournalContentData = {
readonly title: string,
readonly address: string,
readonly isPublic: boolean,
readonly invites: JournalInviteItemData[],
readonly settingsHref: string | null,
readonly label: string | null,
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
readonly knownTypes: string[],
};
export type JournalInviteItemData = {
withdrawHref: string,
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
readonly cancelledAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly journalLink: JournalLinkResource | null,
};
export type JournalLinkResource = {
readonly id: string,
readonly inboxId: string | null,
readonly actorId: string,
readonly hostLinkId: string | null,
readonly role: JournalLinkRole,
readonly state: JournalLinkStatus,
readonly journalName: string,
readonly address: string | null,
readonly knownTypes: string[],
readonly lastNumber: number,
readonly deliveredNumber: number,
readonly receivedNumber: number,
readonly failedTries: number,
readonly isWorkAllowed: boolean,
readonly lastContactAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly linkChanges: LinkChangeResource[],
readonly linkedMessages: LinkedMessageResource[],
readonly members: RemoteMemberResource[],
};
export type JournalLinkRole = 'host' | 'guest';
export type JournalLinkStatus = 'joining' | 'active' | 'away' | 'ended';
export type JournalNameData = {
readonly name: string,
};
export type JournalReport = {
readonly journalName: string,
readonly knownTypes: string[],
readonly receivedNumber: number,
};
export type JournalTunnelResource = {
readonly id: string,
readonly signerActorId: string | null,
readonly codeActorId: string | null,
readonly provider: string,
readonly name: string,
readonly server: string | null,
readonly isChosen: boolean,
readonly state: TunnelStatus,
readonly address: string | null,
readonly isAddressKept: boolean,
readonly changedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly username: string | null,
readonly ownAddress: string | null,
readonly isKeyShared: boolean,
readonly signedInAt: string | null,
readonly isTurnedOn: boolean,
readonly fault: TunnelFault | null,
readonly isRenamed: boolean,
readonly closedAt: string | null,
readonly ownersToldAt: string | null,
readonly isServiceOn: boolean,
readonly origin: SignInOrigin,
readonly codeExpiresAt: string,
readonly machineNumber: number,
readonly printedAddress: string | null,
readonly seenAt: string | null,
readonly reach: TunnelReach | null,
readonly checkedAt: string | null,
};
export type LinkChangeResource = {
readonly id: string,
readonly journalLinkId: string,
readonly messageId: string,
readonly actorId: string | null,
readonly number: number,
readonly type: LinkChangeType,
readonly revision: number,
readonly reaction: Reaction | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
export type LinkChangeType = 'message.written' | 'message.deleted' | 'reaction.added' | 'reaction.removed' | 'message.read' | 'link.ended';
export type LinkEnding = 'here' | 'there' | 'quiet' | 'moved';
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
readonly isLocal: boolean,
readonly revision: number,
readonly deliveredAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
export type MachineLineData = {
readonly command: string,
readonly question: string,
readonly expiresAt: string,
readonly cancel: PageActionData,
};
export type MadeInviteData = {
withdrawHref: string,
readonly id: string,
readonly label: string,
readonly link: string,
readonly expiresAt: string,
readonly isTemporary: boolean,
};
export type MemberData = {
readonly id: string,
readonly name: string,
readonly kind: string,
};
export type NewGuestLine = {
readonly inboxId: string,
readonly messageId: string,
readonly number: number,
readonly originalMessageId: string,
readonly originalNumber: number,
readonly name: string,
readonly body: string,
readonly sentAt: string,
readonly seenIds: string[],
readonly sentMicros: number,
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
readonly knownTypes: string[],
};
export type NewInvite = {
readonly label: string,
readonly codeDigest: string,
readonly expiresAt: string,
};
export type NewLinkChange = {
readonly type: LinkChangeType,
readonly messageId: string,
readonly revision: number,
readonly actorId: string | null,
readonly reaction: Reaction | null,
};
export type NewLinkedMessage = {
readonly messageId: string,
readonly sharedId: string,
readonly isLocal: boolean,
readonly revision: number,
};
export type NewRemoteMember = {
readonly remoteId: string,
readonly name: string,
readonly type: RemoteMemberType,
};
export type NgrokLogEntry = {
readonly message: any | null,
readonly url: any | null,
};
export type PreviewRequestData = {
readonly code: string,
readonly speaks: number[],
};
export type PreviewResponseData = {
readonly journal: JournalNameData,
readonly label: string,
readonly until: string,
};
export type PublicAddressData = {
readonly state: string,
readonly tone: StateTone,
readonly note: string,
readonly since: string | null,
readonly address: string | null,
readonly isWorking: boolean,
readonly needsSignIn: boolean,
readonly close: PageActionData | null,
readonly closeQuestion: AddressQuestionData | null,
readonly open: PageActionData | null,
};
export type RemoteMemberResource = {
readonly id: string,
readonly actorId: string,
readonly journalLinkId: string,
readonly remoteId: string,
readonly name: string,
readonly type: RemoteMemberType,
readonly leftAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: JournalLinkResource | null,
};
export type RemoteMemberType = 'user' | 'agent';
export type SharedChatData = {
readonly id: string,
readonly name: string,
readonly journal: string,
readonly invitedBy: string,
readonly agents: string,
readonly state: string,
readonly tone: StateTone,
readonly endedAt: string | null,
readonly endsAt: string | null,
readonly leave: PageActionData | null,
readonly again: PageActionData | null,
};
export type SharedChatState = 'ended' | 'connected' | 'offline';
export type SharedChatsData = {
readonly isReachable: boolean,
readonly tunnelsHref: string | null,
readonly join: PageActionData,
readonly invite: PageActionData,
readonly chats: SharedChatData[],
readonly invites: JournalInviteItemData[],
};
export type StandingAddress = {
readonly host: string,
readonly isTunnel: boolean,
readonly seenAt: undefined | null,
};
export type TunlerLogin = {
readonly server: string,
readonly username: string,
readonly password: string,
readonly masterPassword: string | null,
};
export type TunnelFault = 'not-reached' | 'in-use' | 'name-taken' | 'too-many' | 'too-old' | 'did-not-start' | 'key-lost' | 'key-unavailable' | 'ended';
export type TunnelIntegrationData = {
readonly service: TunnelServiceData,
readonly isOn: boolean,
readonly switch: PageActionData,
readonly offQuestion: AddressQuestionData | null,
readonly state: string,
readonly tone: StateTone,
readonly isSignedIn: boolean,
readonly username: string | null,
readonly server: string | null,
readonly signedInAt: string | null,
readonly signedInBy: string | null,
readonly signedInFrom: string | null,
readonly keptUntil: string | null,
readonly signOut: PageActionData | null,
readonly signOutQuestion: AddressQuestionData | null,
readonly signOutNote: string | null,
readonly tunnelsHref: string,
};
export type TunnelReach = 'reached' | 'page-unreachable' | 'viewer-unreachable' | 'unverified';
export type TunnelReachData = {
readonly address: string,
readonly reach: TunnelReach,
};
export type TunnelReading = {
readonly state: TunnelStatus,
readonly address: string | null,
readonly isAddressKept: boolean,
readonly fault: TunnelFault | null,
readonly isRemembered: boolean,
};
export type TunnelRequest = {
readonly name: string,
readonly door: string,
readonly signIn: SignInDetails,
};
export type TunnelServiceData = {
readonly key: string,
readonly name: string,
readonly icon: Icon,
readonly line: string,
readonly isUsed: boolean,
readonly isOpen: boolean,
readonly canSignIn: boolean,
readonly state: string | null,
readonly use: PageActionData | null,
readonly useQuestion: AddressQuestionData | null,
readonly opens: string | null,
readonly caution: string | null,
readonly form: SignInFormData,
readonly signedInAs: Record<string, string>,
readonly found: FoundSignInData[],
readonly machineLine: MachineLineData | null,
readonly signedInAt: string | null,
readonly question: AddressQuestionData | null,
readonly warning: string | null,
};
export type TunnelServiceStatus = 'off' | 'signed-out' | 'signed-in' | 'turned-off' | 'needs-user' | 'starting' | 'in-use' | 'pages-unreachable' | 'viewer-unreachable' | 'failed';
export type TunnelStatus = 'starting' | 'open' | 'refused' | 'stopped';
export type TunnelsData = {
readonly address: PublicAddressData,
readonly services: TunnelServiceData[],
readonly uses: AddressUseData[],
readonly offers: PageActionData[],
readonly disabled: PageActionData[],
};
export type TunnelsPage = {
tunnels: TunnelsData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export const acceptRequestLimits = {
    "members": 20
}
export const acceptResponseLimits = {
    "members": 20
}
export const changeLimits = {
    "type": 32
}
export const createJournalInviteLimits = {
    "label": 120
}
export const exchangeLimits = {
    "members": 20,
    "changes": 20
}
export const joinJournalLimits = {
    "link": 500
}
export const previewResponseLimits = {
    "label": 200
}
