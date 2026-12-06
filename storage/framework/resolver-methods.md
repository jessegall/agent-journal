# Resolver selecting methods: 572

## Only context and id: these go once the class scopes give the context (50)
- AgentFocusResolver::forAgent(string $agentId) | agent
- AgentResolver::listedInProject(string $projectId, int $page) | project
- AgentResolver::workingIn(string $projectId) | project
- AgentResolver::listedOutsideProject(string $projectId, int $page) | project
- AgentResolver::childIdsFor(string $agentId) | agent
- AgentRunningToolResolver::shownFor(string $agentId) | agent
- AgentSessionResolver::liveFor(string $agentId) | agent
- AgentSessionResolver::latestFor(string $agentId) | agent
- AgentSessionResolver::historyFor(string $agentId) | agent
- AgentSessionResolver::liveForAgentWithId(string $agentId, string $sessionId) | agent, session
- AgentSessionResolver::withTokenAndAgent(string $sessionId) | id, session
- AgentSessionResolver::isTargetRunning(StackTarget $target) | id, agent
- AgentSessionResolver::hasRunningFor(string $agentId) | agent
- AgentSessionResolver::forAgentWithId(string $agentId, string $sessionId) | agent, id, session
- AgentSessionResolver::runningIdsFor(string $agentId, int $limit) | agent
- AgentStartChoiceResolver::for(string $agentId) | agent
- AgentStartChoiceResolver::forAgents(array $ids) | agent
- AgentToolCallResolver::newestFor(ActorReference $agent) | actor, agent
- GithubImportResolver::latestFor(ActorReference $owner) | actor
- GithubImportResolver::forAnyoneWithId(string $importId) | id, actor
- GithubImportResolver::ownedByWithId(ActorReference $owner, string $importId) | id, actor
- MemoryResolver::hasAnyFor(ActorReference $owner) | actor
- MemoryResolver::countOwned(ActorReference $owner) | actor
- MemoryResolver::ownedWithId(ActorReference $owner, string $id) | id, actor
- MessageResolver::historyFor(MessageParticipant $reader, string $inboxId, int $limit, int|null $beforeNumber) | actor
- PendingAgentMessageResolver::countFor(ActorReference $agent) | actor, agent
- PendingAgentMessageResolver::waitingFor(ActorReference $agent) | actor, agent
- ProcessRunResolver::forAnyoneWithId(string $runId) | id, project, actor
- ProcessRunResolver::lockedForAnyActor(string $id) | id, project, actor
- ProcessRunResolver::ownedAmong(ActorReference $actor, array $ids, int $limit) | id, actor
- ProcessRunResolver::ownedWithId(ActorReference $actor, string $id) | id, actor
- ProcessRunResolver::forAnyoneInProjectWithId(string $runId) | id, actor
- ProcessRunResolver::isFullyReadable(string $runId) | id, actor
- ProcessRunResolver::forAnyoneAmong(array $ids, int $limit) | id, actor
- ProjectFolderResolver::forProject(string $projectId) | project
- ProjectWorktreeResolver::forAgentIn(string $projectId, string $agentId) | agent, project
- RuleProposalResolver::requestedBy(Project $project, ActorReference $author, string $requestId) | actor, project
- SequenceRunResolver::forAnyoneWithId(string $id) | id, actor
- SequenceRunResolver::forAnyoneAmong(array $ids) | id, actor
- SessionPolicyResolver::forSession(string $sessionId) | session
- SessionPolicyResolver::isFrozenFor(string $sessionId) | session
- SessionSwitchResolver::for(AgentSession $session) | session
- SessionTurnResolver::forSessions(array $ids, int $limit) | session
- SessionTurnResolver::withIdInSession(string $requestId, string $sessionId) | session, id
- SessionTurnResolver::liveFor(string $sessionId) | session
- SessionTurnResolver::hasAnyInSession(string $sessionId) | session
- SettingsRecordResolver::sharedRuntimeForOwner(string $owner) | actor
- SettingsRecordResolver::forOwner(string $owner) | actor
- ShareResolver::proposedBy(ActorReference $requester) | actor
- TurnDispatchResolver::withIdHeldBy(string $id, string $claim) | actor, id

## Every selecting method, by resolver: what it narrows on

## AccountResolver
- defaultsFor(DriverKey $driver) | status or kind: startDefault, ofDriver
- listed() | status or kind: byLabel
- listedPage(int $page, int $size) | status or kind: paginate, byLabel
- hasAnyFor(DriverKey $driver) | status or kind: ofDriver, withoutGlobalScope
- hasAny() | nothing
- isKept(string $accountId) | id: whereKey | status or kind: withoutGlobalScope
- terminal(TerminalDriver $driver, string $hostMachineName) | status or kind: signedInBy, ofDriver, key, labelled

## ActivityMarkResolver
- forChangedSource(MarkChange $change) | status or kind: forSource, inChat, chatId

## AgentFocusResolver
- forAgent(string $agentId) | agent: ofAgent, $agentId
- onRecords(array $records) | status or kind: onRecords

## AgentProjectResolver
- forAgent(string $agentId) | status or kind: mainFirst | agent: ofAgent, $agentId
- desiredWorkspacesFor(string $agentId) | status or kind: mainFirst, resolve, resolveWorkspace | agent: ofAgent, $agentId

## AgentResolver
- subagentsFor(string $id) | status or kind: withListItemRelations, notDeleted | agent: childrenOf
- projectOwnersFor(array $ids) | id: whereKey | status or kind: projectOwner
- listedChildrenFor(Agent $parent) | status or kind: notDeleted | agent: childrenOf, $parent
- listedInProject(string $projectId, int $page) | project: listedWithProject, $projectId
- workingIn(string $projectId) | project: workingIn, $projectId
- listedOutsideProject(string $projectId, int $page) | project: outsideProject, $projectId
- namesFor(array $ids) | id: whereKey
- unretiredWithId(string $id) | status or kind: unretired | id: whereKey
- oldestFirstAmong(array $ids) | id: whereKey
- childIdsFor(string $agentId) | agent: childrenOf, $agentId
- namesById(array $ids) | id: whereKey
- holdingDefaultInbox(string $inboxId) | status or kind: holdingDefaultInbox
- unretiredOnPage(IdListPage $page) | status or kind: onIdPage, unretired

## AgentRestartResolver
- openForAgent(string $agentId) | status or kind: open | agent: ofAgent, $agentId
- lockedForSettlement(string $id) | nothing
- openForAgents(array $ids) | status or kind: open | agent: ofAgents
- isKilledTurn(string $turnId) | status or kind: killedIn

## AgentRunningToolResolver
- shownFor(string $agentId) | agent: ofAgent, $agentId

## AgentSessionResolver
- runningFromRevision(ProfileKey $key, int $revision, int $limit) | status or kind: fromProfileRevision, running
- liveFor(string $agentId) | agent: runningFor, $agentId
- latestFor(string $agentId) | agent: ofAgents, $agentId
- recentForAccounts(array $ids, int $limit) | status or kind: recentOfEachAccount
- runningCountsFor(array $accountIds) | status or kind: countedByAccount, ofAccounts, running
- hasEndedWithId(string $id) | status or kind: ended | id: whereKey
- isRunningWithId(string $id) | status or kind: running | id: whereKey
- isRunningFor(string $sessionId, string $agentId) | agent: ofAgents, $agentId | status or kind: running | id: whereKey | session: $sessionId
- departingIds() | status or kind: departing, running
- historyFor(string $agentId) | agent: ofAgent, $agentId
- liveResourceFor(string $agentId) | agent: runningFor, $agentId | status or kind: asResource
- liveForAgentWithId(string $agentId, string $sessionId) | agent: runningFor, $agentId | session: $sessionId
- latestForAgents(array $ids) | status or kind: newestOfEach
- runningAgentIds(array $ids) | status or kind: oncePerAgent, running | agent: ofAgents
- withTokenAndAgent(string $sessionId) | id: whereKey | session: $sessionId
- isTargetRunning(StackTarget $target) | id: whereKey | agent: runningFor
- withTokensFor(string $agentId) | status or kind: withSessionToken | agent: ofAgent, $agentId
- presentCount(CarbonImmutable $observedAt, PresenceWindow $window) | status or kind: present
- runningForAgents(array $ids) | status or kind: running | agent: ofAgents
- isAnyRunningFor(array $ids) | status or kind: running | agent: ofAgents
- failedRecentFirst(int $limit) | status or kind: failedRecentFirst
- withTokenDigest(string $digest) | status or kind: withSessionTokenDigest, withSessionTokenAndAgent
- hasRunningFor(string $agentId) | agent: runningFor, $agentId
- hasRunningOnAccount(string $accountId) | status or kind: running, ofAccounts
- forAgentWithId(string $agentId, string $sessionId) | agent: ofAgent, $agentId | id: whereKey | session: $sessionId
- runningIdsFor(string $agentId, int $limit) | agent: runningFor, $agentId

## AgentStackRecordResolver
- targetsHolding(array $typeKeys) | status or kind: runningOpen, holdAnyOf
- targetsWithBottomOtherThan(string $typeKey) | status or kind: runningOpen, hasBottomOf
- openFor(StackTarget $target) | status or kind: forTarget, description, assertOpen
- openAuthorizedFor(StackTarget $target) | status or kind: authorizedFor, forTarget, description, assertOpen
- activeFor(StackTarget $target) | status or kind: forTarget, isActive
- activeAuthorizedFor(StackTarget $target) | status or kind: authorizedFor, isActive
- forTargetOfAnyAgent(StackTarget $target) | status or kind: forTarget, description | actor: acrossEveryAgent
- authorizedRecordFor(StackTarget $target) | status or kind: forTarget, description, authorizedFor
- authorizedFor(StackTarget $target) | status or kind: authorizedFor
- tickingOpenFrom(string $stackId, int $limit) | status or kind: fromKey, tickingOpen

## AgentStartChoiceResolver
- for(string $agentId) | agent: ofAgent, $agentId
- forAgents(array $ids) | agent: ofAgents

## AgentToolCallResolver
- newestFor(ActorReference $agent) | actor: ownedBy | agent: $agent
- pastLimitFor(ActorReference $agent) | status or kind: offset | actor: ownedBy | agent: $agent
- requiredFor(string $agentId, string $id) | status or kind: resolve | id: whereKey | actor: ownedBy | agent: $agentId

## AssignmentRecordResolver
- forRecords(string $type, array $ids) | status or kind: ofRecordIds, withoutGlobalScope
- holdersFor(array $ids) | id: whereKey | status or kind: withoutGlobalScope, holder
- assignmentsFor(array $ids) | id: whereKey | status or kind: withoutGlobalScope
- forRecord(RecordIdentity $record) | status or kind: forRecord
- forAnyRecordsOldest(array $idsByType, int $limit) | status or kind: ofAnyRecords
- heldOrSharedRecordIds(AssigneeIdentity $holder, array $shared, string $type, string|null $after, int $limit) | status or kind: byRecordId, withRecordType, heldOrShared | actor: $holder
- heldForRetirement(AssigneeIdentity $holder) | status or kind: heldForRetirement | actor: $holder

## ChatMessageResolver
- forSource(AuthoredModel $source) | status or kind: forSource
- forSourceKey(string $sourceType, string $sourceId) | status or kind: forSourceKey
- forMessage(string $messageId) | status or kind: forSourceKey
- forQuestion(string $questionId) | status or kind: forSourceKey
- newestInInbox(string $inboxId) | status or kind: newestInInbox
- isInInbox(string $inboxId, string $entryId) | id: whereKey | status or kind: ofInbox
- inInboxWithId(string $inboxId, string $entryId) | id: whereKey | status or kind: ofInbox
- inInboxWithIdAndSource(string $inboxId, string $entryId) | id: whereKey | status or kind: withSource, ofInbox
- pageAfterWithSource(ChatMessage $cursor, int $limit) | status or kind: withSource, pageAfter
- pageBeforeWithSource(string $inboxId, ChatMessage|null $cursor, int $limit) | status or kind: withSource, pageBefore
- entriesOrMessagesIn(string $inboxId, array $entryIds, array $messageIds) | status or kind: withSource, entriesOrMessages, ofInbox
- newestQuestionSourceIds(array $inboxIds, int $limit) | status or kind: newestCreatedFirst, ofType, ofInboxes

## ClassificationRuleResolver
- forRule(Project $project, ShellRule $rule) | status or kind: ofRule | project: inProject, $project
- withProjectById(string $id) | id: whereKey | status or kind: withProject
- activeWithRevision(int $limit) | status or kind: withActiveRevision, active

## CommentResolver
- submittedAs(ActorReference $actor, string $submissionKey) | status or kind: submittedAs | actor: $actor
- onTarget(string $type, string $id, int $limit) | status or kind: withAnchor, onTarget
- onTargetAfter(string $type, string $id, string $afterId, int $limit) | status or kind: where, withAnchor, onTarget
- onTargetWithId(string $type, string $id, string $commentId) | id: whereKey | status or kind: withAnchor, onTarget
- publicExcerpts(string $type, string $id, int $characters, int $limit) | status or kind: excerpts, publiclyOrderedOn
- publicExcerptsAfter(string $type, string $id, CarbonImmutable $writtenAt, string $afterId, int $characters, int $limit) | status or kind: excerpts, writtenAfter, publiclyOrderedOn
- amongWithTargets(array $ids) | id: whereKey
- amongWithAnchors(array $ids) | status or kind: withAnchor | id: whereKey

## DisabledSkillResolver
- of(SkillKey $key) | status or kind: ofSkill
- keys() | nothing

## DockEntryResolver
- inInboxForSource(Inbox $inbox, DockIdentity $source) | status or kind: ofSource, inInbox
- inInboxWithIdForSource(Inbox $inbox, string $entryId, DockIdentity $source) | id: whereKey | status or kind: ofSource, inInbox
- isSourceDocked(DockIdentity $source) | status or kind: ofSource
- inboxIdsDocking(DockIdentity $source, int $limit) | status or kind: ofSource
- forSource(DockIdentity $source) | status or kind: ofSource
- inInboxByAssignedAt(Inbox $inbox, int $limit) | status or kind: byAssignedAt, inInbox
- inInboxOlderThan(Inbox $inbox, string|null $assignedAt, string|null $entryId, int $limit) | status or kind: newestAssignedFirst, olderThan, inInbox

## DocumentCloseResolver
- lastClosedFirstFor(string $documentId) | status or kind: lastClosedFirst, ofDocument
- withToken(string $documentId, string $token) | status or kind: withToken, ofDocument

## DocumentDraftResolver
- forDocument(string $documentId) | status or kind: ofDocument
- withToken(string $documentId, string $token) | status or kind: withToken, ofDocument
- heldBy(ActorReference $author) | status or kind: ofAuthor, withAuthorType, withDocument | actor: $author
- isBeingEdited(string $documentId) | status or kind: ofDocument

## DocumentResolver
- published(int|string $reference) | status or kind: withCurrentRevision, sharedPublished, where, numbered, identified | id: whereKey
- numberFor(string $id) | id: whereKey | status or kind: identified
- forReferenceWithCurrentRevision(int|string $number) | status or kind: numberedInJournal, numbered, identified | id: whereKey
- isSharedPublished(string $id) | id: whereKey | status or kind: sharedPublished
- sharedWithIdAndCurrentRevision(string $id) | id: whereKey | status or kind: withCurrentRevision, sharedPublished
- sharedAmongWithCurrentRevision(array $ids) | id: whereKey | status or kind: withCurrentRevision, sharedPublished
- amongWithRevisionCards(array $ids) | status or kind: withCurrentRevisionCard | id: whereKey
- amongWithCurrentRevision(array $ids) | status or kind: withCurrentRevision | id: whereKey
- publishedNumberedWithDraft(int $number) | status or kind: withNumber, withDraft, sharedPublished

## DocumentRevisionResolver
- bodyBytesFor(string $id) | status or kind: withBodyBytes | id: whereKey
- bodyFor(string $id) | id: whereKey

## EngineFrameTimeResolver
- settledAtFor(array $ids) | status or kind: ofFrames

## EvidencePermitResolver
- forRequestWithId(string $permitId, string $requestId) | status or kind: ofShellRequest | id: whereKey
- newestConsumedSampling(ShellRequest $request) | status or kind: newestConsumedFirst, sampling

## EvidenceReadResolver
- forRunReadBy(ProcessRun $run, ActorReference $reader, int $limit) | status or kind: ofRunReadBy | actor: $reader

## GithubHandoverResolver
- waitingOn(string $codeDigest) | status or kind: waitingOn | actor: acrossActors
- isWaitingFor(string $codeDigest) | status or kind: waitingOn | actor: acrossActors

## GithubImportResolver
- latestFor(ActorReference $owner) | actor: ownedBy, $owner
- latestForRepository(ActorReference $owner, string $repositoryId) | status or kind: ofRepository | actor: ownedBy, $owner
- forAnyoneWithId(string $importId) | id: whereKey | actor: acrossActors
- cloningByDigest(string $credentialDigest) | status or kind: cloningWith | actor: acrossActors
- reservedExports(ActorReference $owner, array $ids) | status or kind: pendingExports | actor: ownedBy, $owner
- ownedByWithId(ActorReference $owner, string $importId) | id: whereKey | actor: ownedBy, $owner

## HookCallResolver
- forHookId(string $hookId) | status or kind: forHookId

## HostMachineFolderResolver
- linked() | status or kind: linked
- linkedWithId(string $id) | id: whereKey | status or kind: linked | actor: acrossActors
- linkedForProject(string $projectId) | project: ofProject, $projectId | status or kind: linked | actor: acrossActors
- linkedByKeyDigest(string $digest) | status or kind: withKeyDigest, linked | actor: acrossActors

## InboxMemberResolver
- activeFor(string $inboxId, ActorReference $actor) | actor: ofActor, $actor | status or kind: ofInbox, active
- active(string $inboxId, ActorReference $actor) | status or kind: ofInbox, active | actor: ofActor, $actor
- activeIdsAmong(array $ids) | id: whereKey | status or kind: active
- attachedInboxIdsAmong(ActorReference $actor, array $ids) | status or kind: ofInboxes, active | actor: ofActor, $actor
- activeActorsFor(string $inboxId) | status or kind: ofInbox, active
- attachedTo(array $ids, string $actorClass) | status or kind: unique, inJoinOrder, ofActorType, ofInboxes, active
- isAttached(string $inboxId, ActorReference $actor) | status or kind: ofInbox, active | actor: ofActor, $actor
- hasActiveUserIn(string $inboxId) | status or kind: ofActorType, active, ofInbox
- activeInboxIdsFor(ActorReference $actor) | actor: ofActor, $actor | status or kind: active
- activeInboxIdsAmong(ActorReference $actor, array $ids) | status or kind: ofInboxes, active | actor: ofActor, $actor

## InboxMemberSetResolver
- forInbox(string $inboxId) | status or kind: ofInbox
- isHeld(string $memberKey) | id: whereKey

## InboxResolver
- named(string $name) | status or kind: withName
- namedForAssignee(AssigneeIdentity $assignee) | id: whereKey | status or kind: named
- addressedTo(InboxMembers $members) | status or kind: addressedTo
- oldestLockedWithExactly(InboxMembers $members) | status or kind: withExactly
- oldestForwardingFor(ActorReference $actor) | status or kind: attachedTo, forwarding | actor: $actor
- notRemovingWithId(string $inboxId) | id: whereKey | status or kind: notRemoving
- namedAmong(array $ids) | id: whereKey | status or kind: named
- sharedWithParentFor(Agent $agent) | status or kind: isSubagent, addressedTo | agent: $agent
- namedOnPage(IdListPage $page) | status or kind: onIdPage, named

## IntegrationAccountResolver
- githubFor(ActorReference $owner) | status or kind: of | actor: ownedBy, $owner

## LinkResolver
- between(Model $source, Model $target) | status or kind: between
- touchingKey(Model $source, string $targetType, string $targetId) | status or kind: touchingKey, touching
- touching(Model $record, int $limit) | status or kind: touching
- fromRecordToType(Model $record, string $type) | status or kind: fromRecordToType
- touchingKeyOldest(string $type, string $id, int $limit) | status or kind: touchingKey
- touchingAll(Model $record) | status or kind: touching

## MemoryResolver
- owned() | nothing
- textsFor(ActorReference $owner) | status or kind: byWeightDescendingThenId | actor: ownedBy, $owner
- hasAnyFor(ActorReference $owner) | actor: ownedBy, $owner
- ownedPage(ActorReference $owner, int $page, int $size) | status or kind: forPage, orderBy, orderByDesc | actor: ownedBy, $owner
- countOwned(ActorReference $owner) | actor: ownedBy, $owner
- ownedWithId(ActorReference $owner, string $id) | id: whereKey | actor: ownedBy, $owner

## MessageHandlingResolver
- forMessageAndReader(string $messageId, ActorReference $reader) | status or kind: ofReader, ofMessage | actor: $reader

## MessagePinResolver
- ownedForMessage(ActorReference $owner, string $inboxId, string $messageId) | status or kind: ofMessage | actor: ownedBy, $owner
- newestOwned(ActorReference $owner, int $limit) | status or kind: newestPinnedFirst | actor: ownedBy, $owner

## MessageReadEntryResolver
- forReader(Message $message, MessageSender&MessageReceiver $reader) | status or kind: ofReader, ofMessages | actor: $reader
- messageIdsReadBy(MessageParticipant $reader, array $ids) | status or kind: ofMessages, ofReader | actor: $reader
- messageIdsReadByOthers(MessageParticipant $reader, array $ids) | status or kind: notOfReader, ofMessages | actor: $reader
- forMessages(array $ids) | status or kind: ofMessages

## MessageResolver
- sentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit) | status or kind: newestNumberFirst, sentBetween
- historyFor(MessageParticipant $reader, string $inboxId, int $limit, int|null $beforeNumber) | actor: $reader
- unreadIn(string $inboxId, MessageParticipant $reader, int $limit) | status or kind: unreadBy, inInbox | actor: $reader
- unreadInInboxAmong(string $inboxId, MessageParticipant $reader, array $ids) | status or kind: reorder, unreadBy, inInbox | id: whereKey | actor: $reader
- grantedUnansweredInInboxWithId(MessageParticipant $reader, string $inboxId, string $messageId) | id: whereKey | status or kind: grantedUnansweredBy, inInbox | actor: $reader
- withId(string $id) | id: whereKey
- isInInboxQuery(string $id, Builder $inboxes) | status or kind: inInboxQuery | id: whereKey
- isRepliedBy(string $inboxId, int $number, MessageParticipant $sender) | status or kind: repliedToBy, withNumber, inInbox
- unreadCountsIn(array $inboxIds, MessageParticipant $reader) | status or kind: countUnreadPerInbox, unreadBy, inInboxes | actor: $reader
- unreadInboxIds(MessageParticipant $reader, string|null $after, int $limit) | status or kind: unreadInboxPage, unreadBy | actor: $reader
- grantedUnansweredAfter(MessageParticipant $reader, ReplyRecoveryCursor|null $after, int $limit) | status or kind: replyPage, grantedUnansweredBy | actor: $reader
- countUnreadIn(string $inboxId, MessageParticipant $reader) | status or kind: unreadBy, inInbox | actor: $reader
- awaitingDeliveryInTurn(MessageParticipant $reader, string $turnId, int $limit) | status or kind: ofTurnOrigins, awaitingDelivery, unreadBy | actor: $reader
- amongInIdOrder(EloquentCollection $messages) | id: whereKey
- numberedIn(string $inboxId, int $number) | status or kind: withNumber, inInbox
- isUnreadBy(MessageParticipant $reader, string $messageId) | id: whereKey | status or kind: unreadBy | actor: $reader
- unreadCountFor(MessageParticipant $reader) | status or kind: unreadBy | actor: $reader
- inInboxesForAmong(ActorReference $actor, array $ids) | id: whereKey | status or kind: inInboxesOf | actor: $actor
- inInboxWithId(string $inboxId, string $id) | id: whereKey | status or kind: inInbox
- unreadBy(MessageParticipant $reader, int $limit) | status or kind: unreadBy | actor: $reader
- idsRepliedToByOthers(MessageParticipant $reader, array $ids) | status or kind: whereNotSender, replying | actor: $reader

## ModuleRuleBundleResolver
- forBundle(Project $project, RuleBundle $bundle) | status or kind: ofBundle | project: inProject, $project
- atMost(int $limit) | nothing

## NotificationChangeResolver
- between(string $scopeId, int $afterVersion, int $throughVersion, int $limit) | status or kind: inVersionOrder, versionedBetween, ofScope
- oldestVersionFor(string $scopeId) | status or kind: ofScope

## NotificationReceiptResolver
- visibleInScope(string $scopeId, int|null $beforeSequence, int $limit) | status or kind: newestSequenceFirst, beforeSequence, visible, inScope
- unreadThrough(string $scopeId, int $afterSequence, int $through, int $limit) | status or kind: inSequenceOrder, inSequenceRange, visible, unread, inScope
- inScopeWithId(string $scopeId, string $id) | id: whereKey | status or kind: inScope
- allForTarget(string $scopeId, string $targetKey, string $targetId, int $limit) | status or kind: ofOccurrences, inScope, subjectTarget
- forTarget(string $scopeId, string $targetKey, string $targetId) | status or kind: ofOccurrences, inScope, subjectTarget
- visibleWithTargetIn(string $scopeId, string $targetKey, Builder $ids, int $limit) | status or kind: ofOccurrences, visible, inScope, targeting
- amongWithOccurrences(array $ids) | id: whereKey

## NotificationScopeResolver
- for(string $key, ActorReference $recipient) | status or kind: ofRecipient | actor: $recipient
- userFor(string $id) | status or kind: ofUsers | id: whereKey
- pendingMarkAllIds() | status or kind: pendingMarkAll
- forRecipient(string $key, ActorReference $recipient) | status or kind: ofRecipient | actor: $recipient

## OutputAssessmentResolver
- latestFor(SegmentRun $segment) | status or kind: ofSegment

## OutputChunkResolver
- pageAfter(string $id) | status or kind: afterId
- newestForSegment(string $runId) | status or kind: byOffsetDescending, ofSegmentRun
- forSegmentRunsAtMost(array $ids, int $limit) | status or kind: ofSegmentRuns

## PendingAgentMessageResolver
- countFor(ActorReference $agent) | actor: ownedBy | agent: $agent
- waitingFor(ActorReference $agent) | actor: ownedBy | agent: $agent
- forReceipt(string $receiptKey) | id: whereKey

## PendingFactDeliveryResolver
- lockedDue(array|null $ids, int $limit) | status or kind: due | id: whereKey

## PermissionRevocationResolver
- afterRevocations(ShellPermissions $permissions) | status or kind: ofSource, narrowing

## PhaseCheckResolver
- forReceipt(Phase $phase, string $receiptId) | status or kind: ofReceipt, ofPhase

## PhaseResolver
- numberedInPlanId(string $planId, int $number) | status or kind: numbered, ofPlan
- currentNumbersFor(array $planIds) | status or kind: perPlan, selectRaw, ofPlans
- headingsIn(string $planId, int $after, int $limit) | status or kind: inNumberOrder, numberedAfter, ofPlan
- holdingTask(string $taskId) | status or kind: withPlan, holdingTask
- forPlanByNumber(string $planId) | status or kind: byNumber, ofPlan
- keyShared(string $id) | id: whereKey
- existingIdsAmong(array $ids) | id: whereKey
- forPlans(array $ids) | status or kind: ofPlans

## PhaseTaskResolver
- phaseNumbersInPlan(string $planId) | status or kind: inPlanOrder
- taskIdsByPhase(array $ids) | status or kind: inPositionOrder, ofPhases
- pageFor(string $phaseId, int $afterPosition, int $limit) | status or kind: inPositionOrder, placedAfter, ofPhase
- countInPhase(string $phaseId) | status or kind: ofPhase
- forTasks(array $ids) | status or kind: ofTasks
- taskIdsForPhases(array $ids) | status or kind: byPhaseIdThenPosition, ofPhases
- taskIdsForPlan(string $planId) | status or kind: inPlanOrder
- taskIdsForPhase(string $phaseId) | status or kind: inPositionOrder, ofPhase
- forPhasesByPosition(array $ids) | status or kind: byPosition, ofPhases

## PlanResolver
- editableWithId(string $planId) | status or kind: assertNotUnderReview
- numbered(int $number) | status or kind: numberedInJournal
- existsWithId(string $id) | id: whereKey
- startedAmong(array $ids) | status or kind: inStates, amongIds
- listedPage(string|null $search, array $states, Option $focused, int $page, int $size) | status or kind: forPage, listOrder, inStates, matching
- countListed(string|null $search, array $states) | status or kind: inStates, matching
- heldPage(array $ids, string|null $search, array $states, Option $focused, int $page, int $size) | status or kind: forPage, listOrder, inStates, matching, amongIds
- countHeld(array $ids, string|null $search, array $states) | status or kind: inStates, matching, amongIds
- isListed(string $id, string|null $search) | id: whereKey | status or kind: matching
- keyShared(string $id) | id: whereKey
- existingIdsAmong(array $ids) | id: whereKey
- amongWithColumns(array $ids, array $columns) | id: whereKey

## PlanReviewEditionResolver
- requestedFor(string $planId) | status or kind: newestNumberFirst, inState, ofPlan
- numberedIn(string $planId, int $number) | status or kind: numbered, ofPlan
- latestFor(string $planId) | status or kind: newestNumberFirst, ofPlan
- latestApprovalFor(string $planId) | status or kind: newestNumberFirst, inState, ofPlan
- currentApprovalFor(string $planId) | status or kind: newestNumberFirst, current, inState, ofPlan
- nextNumberFor(Plan $plan) | status or kind: ofPlan

## ProblemChangeResolver
- nextSequence() | nothing
- latestSequence() | nothing
- afterSequence(int $sequence, int $limit) | status or kind: afterSequence
- oldestSequence() | nothing

## ProblemIgnoreResolver
- forOwnerForProblem(ActorReference $owner, Problem $problem) | status or kind: forProblem | actor: byActor, $owner
- isIgnoredBy(Problem $problem, ActorReference $owner) | status or kind: forDigest, forProblem | actor: byActor, $owner

## ProblemResolver
- active(ProblemSubject $subject) | status or kind: activeFor
- isHandoffMessage(ActorReference $reader, string $messageId) | status or kind: withMessage, handedTo | actor: $reader
- countClosedAs(ProblemStatus $status) | status or kind: closedAs
- countHiddenFrom(ActorReference $owner) | status or kind: hiddenFrom, active | actor: $owner
- activeKeysAmong(array $keys) | status or kind: ofActiveKeys, active

## ProcessEventResolver
- atSequence(ProcessRun $run, int $sequence) | status or kind: atSequence, ofRun
- nextSequenceFor(ProcessRun $run) | status or kind: ofRun
- atSequenceFor(ProcessRun $run, int $sequence) | status or kind: atSequence, ofRun

## ProcessOutputResolver
- forRun(string $runId) | status or kind: ofRun
- byNumber(int $number) | status or kind: numbered
- hasMovedOnFor(string $runId) | status or kind: movedOn, ofRun

## ProcessRunResolver
- forAnyoneWithId(string $runId) | id: whereKey | project: acrossProjects | actor: acrossActors
- newestForActor(string $actorId, int $limit) | status or kind: withAllSegments, ofActorId | actor: acrossActors
- lockedForAnyActor(string $id) | id: whereKey | project: acrossProjects | actor: acrossActors
- unfinishedInProject(string $projectId, int $limit) | status or kind: unfinished | project: inProject, $projectId | actor: acrossActors
- silentSince(CarbonImmutable $moment, int $limit) | status or kind: silentSince | actor: acrossActors
- silentSinceWithId(CarbonImmutable $moment, string $runId) | id: whereKey | status or kind: silentSince | actor: acrossActors
- ownedAmong(ActorReference $actor, array $ids, int $limit) | id: whereKey | actor: ownedBy, $actor
- forAdmission(ActorReference $actor, string $requestKey) | status or kind: ofAdmission | actor: ownedBy, $actor
- withAllSegmentsAmong(array $ids) | id: whereKey | status or kind: withAllSegments | actor: acrossActors
- callerIdsAmong(array $ids) | id: whereKey
- ownedWithId(ActorReference $actor, string $id) | id: whereKey | actor: ownedBy, $actor
- forAnyoneInProjectWithId(string $runId) | id: whereKey | actor: acrossActors
- isFullyReadable(string $runId) | id: whereKey | actor: forActor
- forAnyoneAmong(array $ids, int $limit) | id: whereKey | actor: acrossActors
- withAllSegmentsById(array $ids) | id: whereKey | status or kind: withAllSegments

## ProfileDraftEditResolver
- after(ProfileDraft $draft, int $version, int $limit) | status or kind: afterVersion

## ProfileDraftResolver
- forProfile(ProfileKey $profile) | status or kind: ofProfile
- forProfileOrNew(ProfileKey $profile) | status or kind: ofProfile
- lockedFor(ProfileKey $profile) | nothing
- lockedForProfiles(array $profiles) | status or kind: inProfileOrder, ofProfiles

## ProfileResolver
- byKey(ProfileKey $key) | status or kind: withKey
- current() | status or kind: inKeyOrder, unretired, listed
- currentWithKeys(array $keys) | status or kind: inKeyOrder, unretired, withKeys
- listed(int $limit) | status or kind: inKeyOrder, listed
- hasCurrent(ProfileKey $key) | status or kind: unretired, withKey
- scriptsEditableBy(ProfileKey $profile, ActorReference $actor) | status or kind: withKey, for, isHeldBy, resolve | actor: $actor

## ProfileRevisionResolver
- currentFor(Profile $profile) | id: whereKey | status or kind: ofProfile
- numbered(Profile $profile, int $revision) | status or kind: atRevision, ofProfile
- currentSources(array $keys) | status or kind: currentOfProfiles, getAttribute
- nextRevisionFor(Profile $profile) | status or kind: ofProfile

## ProfileRevisionRetirementResolver
- isRetired(ProfileKey $key, int $revision) | status or kind: ofRevision

## ProfileRunResolver
- withIdAndResults(string $id) | id: whereKey | status or kind: withResults

## ProfileSkillResolver
- of(Profile $profile, SkillKey $key) | status or kind: ofSkill, ofProfile
- accessesFor(string $profileId) | status or kind: bySkillKey, ofProfile
- accessesTo(SkillKey $key) | status or kind: ofSkill
- noAccessCounts() | status or kind: countBy, refused

## ProjectExportAttemptResolver
- openForActor() | status or kind: open
- waitingByDigest(string $codeDigest) | status or kind: waitingOn | actor: acrossActors
- isWaitingFor(string $codeDigest) | status or kind: waitingOn, isLive | actor: acrossActors
- folderReportStatus(string $codeDigest) | status or kind: reportedWith, getOrElse | actor: acrossActors
- liveForActor() | status or kind: isLive

## ProjectFolderResolver
- forProject(string $projectId) | project: ofProject, $projectId
- forExport(string $export) | status or kind: ofExport
- readyForProject(string $projectId) | status or kind: ready | project: ofProject, $projectId
- forExports(array $exports) | status or kind: ofExports
- hasWorktreesIn(string $projectId) | status or kind: allowingWorktrees, ready | project: ofProject, $projectId
- readyForProjects(array $ids) | status or kind: ready | project: ofProjects

## ProjectResolver
- listed() | status or kind: inLabelOrder, withoutRemovedFolder
- cataloguePage(string|null $afterId, int $limit) | status or kind: afterId
- withKey(string $key) | status or kind: withKey
- localWhenMade() | status or kind: withKey
- labelsFor(array $ids) | id: whereKey
- existsWithKey(string $key) | status or kind: withKey

## ProjectWorktreeResolver
- forAgentIn(string $projectId, string $agentId) | agent: ofAgentIn, $agentId | project: $projectId
- removingByOperation(string $treeId, string $operationId) | status or kind: forOperation, removing | id: whereKey
- pageForProject(string $projectId, int $page) | project: inProject, $projectId | status or kind: paginate
- hasRetainedIn(string $projectId) | status or kind: retained | project: inProject, $projectId
- pendingRemovals() | status or kind: removing

## QuestionAnswerNoticeResolver
- forQuestion(Question $question) | status or kind: ofQuestion
- undeliveredFor(ActorReference $recipient, int $limit) | status or kind: undeliveredFor | actor: $recipient

## QuestionResolver
- unansweredNewestFirst(int $limit) | status or kind: unansweredNewestFirst

## ReaderPositionResolver
- forPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose) | status or kind: forPurpose
- newestForSegment(string $runId) | status or kind: newestUpdatedFirst, ofSegmentRun
- liveForSegment(string $runId) | status or kind: withPurpose, ofSegmentRun

## ReaderProofResolver
- forReaderRevisionWithId(string $revisionId, string $proofId) | id: whereKey | status or kind: ofReaderRevision

## ReaderRevisionResolver
- forShellRequest(string $requestId, int $limit) | status or kind: ofShellRequest
- forShellRequestWithId(string $requestId, string $readerId) | id: whereKey | status or kind: ofShellRequest

## RecordSettlementResolver
- onRecord(string $type, string $id) | status or kind: onRecord

## ReportResolver
- published(int|string $reference) | status or kind: sharedPublished, where, numbered, identified | id: whereKey
- forReference(int|string $reference) | status or kind: numberedInJournal, numbered, identified | id: whereKey
- bodyBytesFor(string $id) | status or kind: withBodyBytes | id: whereKey
- sharedPublishedWithId(string $id) | id: whereKey | status or kind: sharedPublished
- isSharedPublished(string $id) | id: whereKey | status or kind: sharedPublished
- sharedPublishedAmong(array $ids) | id: whereKey | status or kind: sharedPublished
- sharedPublishedAmongWithColumns(array $ids, array $columns) | id: whereKey | status or kind: sharedPublished
- sharedPublishedNumbered(array $numbers) | status or kind: withAnyNumber, sharedPublished
- bodyFor(string $id) | id: whereKey
- countOpen() | status or kind: inAttention, sharedPublished

## ReporterRunResolver
- runningFor(ActorReference $reporter) | status or kind: running, ofReporter
- newestFiled() | status or kind: newestWindowFirst, filed
- hasStartedSince(CarbonImmutable $moment) | status or kind: startedSince
- nextWindowStart(CarbonImmutable $firstStart) | status or kind: newestWindowFirst

## RequestLogEntryResolver
- page(RequestLogFilter $filter, string|null $beforeId, int $limit) | status or kind: olderThan, tap, filter
- withId(string $id) | id: whereKey
- countMatching(RequestLogFilter $filter) | status or kind: tap, filter
- countAll() | nothing

## ResultReceiptResolver
- current(string $receiptId) | id: whereKey | status or kind: current
- currentForSegment(string $runId) | status or kind: ofSegmentRun, current

## RetainedDraftResolver
- recoverableWithId(string $id) | id: whereKey | status or kind: forRecovery

## RetainedPageResolver
- unexpiredWithId(string $pageId, CarbonImmutable $moment) | status or kind: unexpiredAt | id: whereKey

## RuleProposalResolver
- requestedBy(Project $project, ActorReference $author, string $requestId) | actor: requestedBy, $author | project: inProject, $project
- forShellRequest(string $requestId) | status or kind: ofShellRequest
- forShellRequestUpTo(string $requestId, int $limit) | status or kind: ofShellRequest

## RuleProposalRevisionResolver
- replying(ShellRequest $request, int $revision) | status or kind: replying

## RuleResolver
- ownerKeyFor(string $id) | status or kind: key, projectOwner
- activeOldestFirst() | status or kind: active
- numbered(int $number) | status or kind: numberedInJournal
- newestFirst() | nothing
- listedPage(string $search, array $statuses, int $page, int $size) | status or kind: forPage, orderByDesc, inStatuses, matching
- countListed(string $search, array $statuses) | status or kind: inStatuses, matching
- isAnyAwaitingReview() | status or kind: awaitingReview
- countActive() | status or kind: active

## RuleRevisionResolver
- nextRevisionFor(Project $project, ShellRule $rule) | status or kind: ofRule | project: inProject, $project
- forProposalRevision(string $revisionId) | status or kind: ofRuleProposalRevision
- numberedForRule(ClassificationRule $rule, int $revision) | status or kind: withRevision, ofRule | project: inProject

## RunOutcomeResolver
- forRun(ProcessRun $run) | status or kind: ofAttempt
- forAttempt(string $attemptId) | status or kind: ofAttempt
- versionFor(string $runId) | status or kind: ofRun
- newestNumberedForActor(string $actorId) | status or kind: runIds, ids, ofActorId, ofRunsIn | project: acrossProjects | actor: acrossActors

## ScriptEditorBindingResolver
- forAgent(ProfileKey $profile, ActorReference $actor) | agent: ofAgent | status or kind: forProfile, current | actor: $actor
- currentFor(ProfileKey $profile, string $owner) | status or kind: ofOwner, forProfile, current | actor: $owner
- currentForAgent(string $agent) | agent: ofAgent, $agent | status or kind: current
- forInbox(string $inbox) | status or kind: ofInbox
- isEditorInbox(string $inbox) | status or kind: ofInbox
- hasCurrentInbox(string $position, string $owner, string $inbox) | status or kind: ofInbox, ofOwner, current | id: whereKey | actor: $owner
- dueBefore(CarbonImmutable $now) | status or kind: dueAt, running, current
- inboxIds() | nothing
- agentIds() | nothing
- hasSaveMessageReached(ScriptEditorBinding $binding) | status or kind: resolve, optional, isEmpty, keyFor
- boundEditorFor(ProfileKey $profile, ActorReference $actor) | status or kind: scriptEditorNotBound, forProfile, current | agent: ofAgent | actor: $actor

## ScriptTestRunResolver
- recentFor(ProfileKey $profile, int $limit) | status or kind: ofProfile, asResource

## SegmentRunResolver
- hasAnyFor(string $runId) | status or kind: ofProcessRun
- newestNodeFor(string $runId) | status or kind: startedLastFirst, ofProcessRun
- withOutputSince(CarbonImmutable $since, int $limit) | status or kind: withOutputSince
- endedUnassessedFor(ProcessRun $run, int $limit) | status or kind: endedUnassessedOf
- operationFor(string $runId) | id: whereKey
- forRunAtMost(string $runId, int $limit) | status or kind: ofRuns
- sampledEndCodesFor(ShellRequest $request) | nothing
- forRunsAtMost(array $ids, int $limit) | status or kind: ofRuns
- forRunAt(string $runId, int $node, int $attempt) | status or kind: withAttempt, atNode, ofProcessRun
- latestAttemptAt(string $runId, int $node) | status or kind: newestAttemptFirst, atNode, ofProcessRun

## SequenceRunResolver
- numbered(int $number) | status or kind: numberedInJournal, forNumber | actor: forActor
- followedBy(ActorReference $follower, string $runId) | actor: ownedBy, $follower | status or kind: forId
- lockedById(string $id) | id: whereKey | status or kind: whereNull, withoutGlobalScope, forId | actor: forActor
- forAnyoneWithId(string $id) | id: whereKey | actor: acrossActors
- forAnyoneAmong(array $ids) | id: whereKey | actor: acrossActors

## SessionPolicyResolver
- frozenFor(string $sessionId) | session: ofSession, $sessionId | status or kind: withoutFrozenPolicy
- forSession(string $sessionId) | session: ofSession, $sessionId
- isFrozenFor(string $sessionId) | session: ofSession, $sessionId

## SessionProjectResolver
- forSession(string $sessionId) | status or kind: mainFirst | session: ofSession, $sessionId
- holderSessionIds(string $projectId) | status or kind: holding | project: $projectId
- hasVersion(SessionProjectVersion $version) | status or kind: atRevision, holding | id: whereKey | session: ofSession
- hasProject(string $sessionId, string $projectId) | status or kind: holding | session: ofSession, $sessionId | project: $projectId

## SessionSwitchResolver
- for(AgentSession $session) | session: ofSession, $session

## SessionTurnResolver
- forSessions(array $ids, int $limit) | session: ofSessions
- reservedWithId(string $turnId) | status or kind: reserved | id: whereKey
- withIdInSession(string $requestId, string $sessionId) | session: ofSession, $sessionId | id: whereKey
- liveFor(string $sessionId) | session: liveOf, $sessionId
- unwatchedIds() | status or kind: subMinute, unwatchedSince
- hasAnyInSession(string $sessionId) | session: ofSession, $sessionId
- admittedLiveSessionIds() | status or kind: inLiveSessions
- countCreatedSince(CarbonImmutable $since) | status or kind: createdSince

## SettingsRecordResolver
- sharedRuntimeForOwner(string $owner) | actor: ownedBy, $owner
- isStorageReady() | status or kind: getModel, hasTable, getSchemaBuilder, getConnection, getTable
- sharedRuntimeForOwners(array $owners) | status or kind: ofOwners
- forOwner(string $owner) | actor: ownedBy, $owner

## SetupRunResolver
- ownedWithId(string $id) | id: whereKey
- setupKeysForOwner() | nothing
- openRunIdsForOwner() | status or kind: inSetupOrder, stillOpen

## ShareAuditResolver
- pageFor(Share $share, string|null $after, int $records) | status or kind: olderThanWhenNamed, ofShare
- pastRetention(CarbonImmutable $now, int $most) | status or kind: pastRetentionAt

## ShareGatewayConfigurationResolver
- enabledWithId(string $configurationId) | id: whereKey | status or kind: enabled
- defaultsOtherThan(string $configurationId) | status or kind: whereKeyNot, markedDefault
- allById(array $ids) | id: whereKey
- usableDefault() | status or kind: markedDefault, enabled
- allRevisions() | nothing
- gatewayKeysFor(array $ids) | id: whereKey
- nextVersionFor(string $gatewayKey) | status or kind: forGateway
- gatewayKeyFor(string $configurationId) | nothing

## ShareGatewayEndpointResolver
- runningFor(ShareGatewayConfiguration $configuration, string $runId) | status or kind: newestVersionFirst, stillRunning, ofRun, ofConfiguration
- runningForOtherRuns(string $runId) | status or kind: stillRunning, notOfRun
- openForRun(string $runId) | status or kind: open, ofRun
- forConfigurationVersionAndRun(string $configurationId, int $version, string $runId) | status or kind: ofRun, atVersion, ofConfiguration
- hasAnyRunningFor(ShareGatewayConfiguration $configuration) | status or kind: stillRunning, ofConfiguration
- nextVersionFor(ShareGatewayConfiguration $configuration) | status or kind: ofConfiguration
- newestRunningFor(string $configurationId) | status or kind: newestVersionFirst, stillRunning, ofConfiguration

## ShareGatewayOperationResolver
- unfinishedOpensFor(string $configurationId) | status or kind: ofType, ofConfiguration, unfinished
- unfinishedClaimedByOtherThan(string $runId) | status or kind: claimedByOtherThan, unfinished
- nextClaimable() | status or kind: claimable
- configurationsWaitingToOpen(array $ids) | status or kind: ofType, ofConfigurations, unfinished

## ShareInstallationResolver
- hasLiveRun() | status or kind: leasedNow, named

## ShareMemberResolver
- currentFor(Share $share) | status or kind: stillApproved, ofScope
- approvedLinkIdsFor(Share $share) | status or kind: stillApproved, ofScope
- isApprovedInLiveShare(RecordIdentity $record) | status or kind: stillApproved, targeting, resolve, contains
- isApprovedOverLiveLink(Share $share, RecordIdentity $source, RecordIdentity $target) | status or kind: targeting, fromSource, stillApproved, ofScope | id: whereKey
- approvedTargetsFrom(Share $share, RecordIdentity $source) | status or kind: fromSource, stillApproved, ofScope

## SharePreviewResolver
- openFor(string $ownerUserId, RecordIdentity $root) | status or kind: stillOpen, ofRoot | actor: ownedBy

## ShareResolver
- pastDeadline(int $most) | status or kind: pastDeadline
- proposedWithId(string $id) | status or kind: proposedNow | id: whereKey
- liveFor(RecordIdentity $root) | status or kind: liveNow, ofRoot
- filteredNewestFirst(ShareListFilters $filters, int $records) | status or kind: filteredBy
- grantedBy(string $ownerUserId, string $id) | status or kind: grantedByOwner | id: whereKey
- reopenableConfigurations() | status or kind: throughGateway, liveNow
- hasAnyLiveOn(string $configurationId) | status or kind: servedBy, liveNow
- proposedCount() | status or kind: proposedNow
- proposedBy(ActorReference $requester) | actor: requestedBy
- liveCount() | status or kind: liveNow
- openProposalsFor(RecordIdentity $root) | status or kind: proposedNow, ofRoot
- forTokenDigest(string $digest) | status or kind: openedByDigest | project: acrossProjects
- awaitingGatewayServedBy(string $configurationId) | status or kind: awaitingGateway, servedBy
- openServedBy(string $configurationId) | status or kind: stillOpen, servedBy
- liveScopeVersions(array $ids) | status or kind: liveNow | id: whereKey
- openFor(string $configurationId) | status or kind: stillOpen, servedBy

## ShellCommandClassificationResolver
- forProgram(string $program) | status or kind: ofProgram
- classifiedAmong(array $programs) | status or kind: ofPrograms

## ShellReceiptResolver
- pastRetention(CarbonImmutable $now, int $batch) | status or kind: pastRetention
- readableKeysFor(array $ids) | id: whereKey
- hasCommandBySince(string $command, string $authorId, CarbonImmutable $since) | status or kind: createdSince, ofCommandBy, withoutGlobalScope
- forCallerRequest(ReceiptCaller $caller, string $command, string $requestKey) | status or kind: withoutGlobalScope, ofRequest | actor: $caller
- lockedFor(ReceiptCaller $caller, string $command, string $requestKey) | status or kind: withoutGlobalScope, ofRequest | actor: $caller
- withRequestKey(string $requestKey) | status or kind: withRequestKey
- currentWithRequestKey(string $requestKey) | status or kind: newestCreatedFirst, withRequestKey, withContractMajor

## ShellRequestResolver
- withIdAndProject(string $id) | id: whereKey
- openForOperation(string $operation) | status or kind: stillOpen, withOperation
- openFor(ActorReference $actor, string $operation, string $bindingDigest) | status or kind: stillOpen, forOperation | actor: byActor, $actor

## SignInAttemptResolver
- shown() | status or kind: shown
- liveFor(DriverKey $driver, SignInMethod $method, string|null $accountId) | status or kind: ofSignIn, live
- liveForAccount(string $accountId) | status or kind: ofAccount, live
- watchIds() | status or kind: subMinute, lastSeenBefore, live
- cleanupIds() | status or kind: needsCleanup
- orphanedGenerationIds() | status or kind: orphanedGeneration

## SkillGenerationResolver
- latest() | nothing

## SkillReadEntryResolver
- isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient) | agent: ofAgent | id: whereKey | status or kind: actorId | actor: $recipient

## SkillRefreshRequestResolver
- hasPending() | status or kind: pending

## SkillRequestResolver
- forActorRequest(ActorReference $actor, string $requestId) | status or kind: ofRequest | actor: byActor, $actor

## SkillResolver
- activeIn(string $environment, int $limit) | status or kind: inKeyOrder, unretired, visibleIn
- isKeyTaken(SkillKey $key) | status or kind: withKey
- numbered(int $number) | status or kind: numberedInJournal

## SkillRevisionResolver
- historyFor(Skill $skill, int $limit) | status or kind: newestRevisionFirst, ofSkill
- currentForEach(array $skills) | id: whereKey
- numbered(Skill $skill, int $revision) | status or kind: atRevision, ofSkill
- nextNumberFor(Skill $skill) | status or kind: ofSkill

## StopCheckResolver
- passedUncertified(int $limit) | status or kind: uncertified, inState, withoutGlobalScope
- forStop(StopIdentity $stop) | status or kind: ofStop, withoutGlobalScope
- agentFor(StopCheckReference $attempt) | status or kind: withoutGlobalScope, resolve
- withIdAndResults(string $attemptId) | id: whereKey | status or kind: withResults

## TaskCheckResolver
- pageFor(string $taskId, string|null $afterId, int $limit) | status or kind: olderThan, ofTask
- forProcessRun(string $runId) | status or kind: ofRun

## TaskHistoryEntryResolver
- pageFor(string $taskId, int|null $beforeSequence, int $limit) | status or kind: newestSequenceFirst, before, ofTask

## TaskLogEntryResolver
- pageAfter(string $taskId, int $sequence, int $limit) | status or kind: inSequenceOrder, after, ofTask
- pageBefore(string $taskId, int|null $sequence, int $limit) | status or kind: newestSequenceFirst, before, ofTask
- nextSequenceFor(Task $task) | status or kind: ofTask
- forTaskWithId(string $taskId, string $entryId) | id: whereKey | status or kind: ofTask

## TaskResolver
- forId(string $id) | id: whereKey
- madeByDuring(ActorReference $creator, CarbonImmutable $from, CarbonImmutable $until, int $limit) | status or kind: oldestMadeFirst, createdBetween, madeBy
- forIds(array $ids) | id: whereKey
- numberFor(string $id) | id: whereKey
- numbered(int $number) | status or kind: numberedInJournal
- finishedCountSince(CarbonImmutable $since) | status or kind: finishedSince
- blockedLongestFirst(int $limit) | status or kind: blockedLongestFirst
- projectIdsFor(array $ids) | id: whereKey
- listed(string|null $search, array $states) | status or kind: orderBy, inStates, matching
- listedAmong(QueryBuilder $ids, string|null $search, array $states) | status or kind: orderBy, inStates, matching, amongSelectedIds
- listedOutside(QueryBuilder $ids, string|null $search, array $states) | status or kind: orderBy, inStates, matching, outsideSelectedIds
- listedHeld(array $ids, string|null $search, array $states) | status or kind: orderBy, inStates, matching, amongIds
- keyShared(string $id) | id: whereKey
- statusesById(array $ids) | id: whereKey
- existingIdsAmong(array $ids) | id: whereKey

## TaskRunResolver
- numberedFor(Task $task, int $number) | status or kind: ofRun
- forPairs(array $pairs) | status or kind: ofAnyPair
- currentFor(Task $task) | nothing

## TaskStartWaitResolver
- forAnyoneWithId(string $id) | id: whereKey | actor: acrossActors | status or kind: for
- openFor(string $taskId) | status or kind: openFor

## TaskWaitResolver
- forDependent(string $dependentId, int $limit) | status or kind: ofDependents
- onPrerequisite(string $prerequisiteId, int $limit) | status or kind: onPrerequisite
- forDependents(array $ids) | status or kind: ofDependents
- between(string $dependentId, string $prerequisiteId) | status or kind: onPrerequisite, ofDependents
- prerequisiteIdsFor(array $dependentIds, int $limit) | status or kind: onePerPrerequisite, ofDependents
- dependentIdsAmong(array $ids) | status or kind: onePerDependent, ofDependents
- within(array $ids) | status or kind: ofDependents

## TextUploadChunkResolver
- bodyFor(TextUpload $upload) | nothing
- storedTextAt(string $uploadId, int $position) | status or kind: atPosition, ofUpload

## TextUploadResolver
- unexpiredWithId(string $id) | id: whereKey | status or kind: unexpired
- sealedWithId(string $id) | id: whereKey | status or kind: alreadySealed, unexpired
- sealedFor(SessionProvenance $sessions, string $sessionId, string $id) | status or kind: withoutGlobalScope, alreadySealed, unexpired, fromSession, forUpload | session: $sessions, $sessionId
- countActive() | status or kind: unconsumed, unexpired

## TurnDispatchResolver
- claimed(int $limit) | status or kind: claimed
- nextDue() | status or kind: due
- withIdHeldBy(string $id, string $claim) | actor: heldBy | id: whereKey

## TurnOriginReceiptResolver
- matchingKeys(SessionTurn $turn, array $keys) | status or kind: forOrigins

## UploadResolver
- unsentAmong(array $ids) | status or kind: unsent | id: whereKey

## UserPresenceResolver
- forUser(string $userId) | status or kind: ofUser
- countFreshAmong(CarbonImmutable $observedAt, PresenceWindow $window, array $ids) | status or kind: ofUsers, freshAt

## UserResolver
- withEmail(string $email) | status or kind: withEmail
- ownerIdFor(string $email) | status or kind: withEmail
- personalValues() | nothing
- enabledIds(int $limit) | status or kind: enabled
- isEnabledUser(string $id) | status or kind: enabled | id: whereKey
- byIdAmong(array $ids) | id: whereKey

