# Resolver makers: 589

## Same query within one resolver
SubjectResolver::optionalInScope = SubjectResolver::oneInScope
SubjectResolver::manyInScope = SubjectResolver::oneInScope
SubjectResolver::pageInScope = SubjectResolver::oneInScope
DocumentResolver::sharedAmongWithCurrentRevision = DocumentResolver::sharedWithIdAndCurrentRevision
ReportResolver::sharedPublishedAmong = ReportResolver::sharedPublishedWithId
SequenceRunResolver::forAnyoneAmong = SequenceRunResolver::forAnyoneWithId

## UserResolver (app/Resolvers/Access/UserResolver.php)
- withEmail(string $email) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withEmail($email));
- ownerIdFor(string $email) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOwnerIdFor($query, $email)); read: $id = $query->withEmail($email)->value('id'); if (is_string($id)) { return $id; } return null;
- personalValues() [scope]
    return new self(static fn(JournalBuilder $query) => self::readPersonalValues($query)); read: $users = $query->get(['name', 'email']); $values = $users->map(fn(User $user) => [$user->name, $user->email]); return array_merge(...$values->all());
- enabledIds(int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readEnabledIds($query, $limit)); read: $userIds = $query->enabled()->byName()->limit($limit)->pluck('id')->all(); $ids = array_map(strval(...), $userIds); return array_values($ids);
- isEnabledUser(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsEnabledUser($query, $id)); read: return $query->whereKey($id)->enabled()->exists();
- byIdAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->byId());

## AccountResolver (app/Resolvers/Accounts/AccountResolver.php)
- defaultsFor(DriverKey $driver) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDriver($driver)->startDefault()->limit(10));
- listed() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->byLabel());
- listedPage(int $page, int $size) [scope]
    return new self(static fn(JournalBuilder $query) => self::readListedPage($query, $page, $size)); read: return $query->byLabel()->paginate($size, ['*'], 'page', $page);
- hasAnyFor(DriverKey $driver) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyFor($query, $driver)); read: return $query->withoutGlobalScope(AccountOwnerScope::class)->ofDriver($driver)->exists();
- hasAny() [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAny($query)); read: return $query->exists();
- isKept(string $accountId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsKept($query, $accountId)); read: return $query->withoutGlobalScope(AccountOwnerScope::class)->whereKey($accountId)->exists();
- terminal(TerminalDriver $driver, string $hostMachineName) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTerminal($query, $driver, $hostMachineName)); read: $accounts = $query->ofDriver($driver->key())->signedInBy(SignInMethod::Terminal); return $accounts->labelled($hostMachineName)->first();

## SignInAttemptResolver (app/Resolvers/Accounts/SignInAttemptResolver.php)
- shown() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->shown(CarbonImmutable::now())->newestFirst()->limit(50));
- liveFor(DriverKey $driver, SignInMethod $method, string|null $accountId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->live()->ofSignIn($driver, $method, $accountId)->newestFirst());
- liveForAccount(string $accountId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->live()->ofAccount($accountId)->newestFirst());
- watchIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readWatchIds($query)); read: $before = CarbonImmutable::now()->subMinute(); $attempts = $query->live()->lastSeenBefore($before)->limit(100)->pluck('id'); return array_values($attempts->all());
- cleanupIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readCleanupIds($query)); read: $attempts = $query->needsCleanup()->oldestFirst()->limit(100)->pluck('id'); return array_values($attempts->all());
- orphanedGenerationIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readOrphanedGenerationIds($query)); read: $attempts = $query->orphanedGeneration()->oldestFirst()->limit(100)->pluck('id'); return array_values($attempts->all());
- lockedById(string $attemptId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedById($query, $attemptId)); read: return $query->locked()->whereKey($attemptId)->firstOrFail();

## DefaultInboxHolderResolver (app/Resolvers/Actors/DefaultInboxHolderResolver.php)
- forActor(ActorReference $actor) [value]
    return self::construct(actor: $actor);

## AgentFocusResolver (app/Resolvers/Agents/AgentFocusResolver.php)
- forAgent(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId));
- onRecords(array $records) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->onRecords($records)->limit(count($records)));

## AgentProjectResolver (app/Resolvers/Agents/AgentProjectResolver.php)
- forAgent(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId)->mainFirst());
- desiredWorkspacesFor(string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readDesiredWorkspacesFor($query, $agentId)); read: $records = array_values($query->ofAgent($agentId)->mainFirst()->get()->all()); $projectIds = array_map(static fn(AgentProject $record) => $record->project_id, $records); $folders = ProjectFolderResolver::readyForProjects($projectIds)->resolve(); self::assertFoldersReady($projectIds, $folde…

## AgentResolver (app/Resolvers/Agents/AgentResolver.php)
- subagentsFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSubagentsFor($query, $id)); read: $subagents = $query->childrenOf([$id])->notDeleted()->withListItemRelations()->lastWorkedFirst()->limit(Agent::SUBAGENT_LIST_MAXIMUM)->get()->all(); return array_values($subagents);
- projectOwnersFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readProjectOwnersFor($query, $ids)); read: return $query->whereKey($ids)->limit(count($ids))->get()->mapWithKeys(fn(Agent $agent) => [$agent->id => $agent->projectOwner()])->all();
- listedChildrenFor(Agent $parent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readListedChildrenFor($query, $parent)); read: $children = $query->childrenOf([$parent->id])->notDeleted()->withCount(['children' => self::shownChildren(...)])->byCreatedAt()->limit(self::CHILD_LIMIT)->get(); return array_values($children->all());
- listedInProject(string $projectId, int $page) [scope]
    return new self(static fn(JournalBuilder $query) => self::readListedInProject($query, $projectId, $page)); read: $query = $query->listedWithProject($projectId)->with('projectRecords'); return self::listedPage($query, $page);
- workingIn(string $projectId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readWorkingIn($query, $projectId)); read: return array_values($query->workingIn($projectId)->limit(self::PROJECT_AGENT_LIMIT)->get()->all());
- listedOutsideProject(string $projectId, int $page) [scope]
    return new self(static fn(JournalBuilder $query) => self::readListedOutsideProject($query, $projectId, $page)); read: return self::listedPage($query->outsideProject($projectId), $page);
- namesFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNamesFor($query, $ids)); read: $found = $query->whereKey($ids)->get()->keyBy('id')->all(); sort($ids, SORT_STRING); return array_map(static fn(string $id): string => self::nameWithId($found[$id] ?? null, $id), $ids);
- unretiredWithId(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->unretired());
- oldestFirstAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->oldestFirst());
- childIdsFor(string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readChildIdsFor($query, $agentId)); read: $childIds = $query->childrenOf([$agentId])->pluck('id')->all(); return self::idsOf($childIds);
- namesById(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNamesById($query, $ids)); read: return $query->whereKey($ids)->limit(count($ids))->pluck('name', 'id')->all();
- holdingDefaultInbox(string $inboxId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->holdingDefaultInbox($inboxId));
- unretiredOnPage(IdListPage $page) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unretired()->oldestFirst()->onIdPage($page));

## AgentRestartResolver (app/Resolvers/Agents/AgentRestartResolver.php)
- openForAgent(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId)->open());
- lockedForSettlement(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForSettlement($query, $id)); read: $restart = $query->findOrFail($id); Agent::locked()->findOrFail($restart->agent_id); return AgentRestart::locked()->findOrFail($id);
- openForAgents(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOpenForAgents($query, $ids)); read: if ($ids === []) { return []; } return $query->ofAgents($ids)->open()->limit(count($ids))->get()->keyBy('agent_id')->all();
- isKilledTurn(string $turnId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsKilledTurn($query, $turnId)); read: return $query->killedIn($turnId)->exists();

## AgentRunningToolResolver (app/Resolvers/Agents/AgentRunningToolResolver.php)
- shownFor(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId));

## AgentSessionResolver (app/Resolvers/Agents/AgentSessionResolver.php)
- runningFromRevision(ProfileKey $key, int $revision, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->running()->fromProfileRevision($key, $revision)->limit($limit));
- liveFor(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->runningFor($agentId)->newestFirst());
- latestFor(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgents([$agentId])->newestFirst());
- recentForAccounts(array $ids, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRecentForAccounts($query, $ids, $limit)); read: $recent = []; foreach ($query->recentOfEachAccount($ids, $limit)->get() as $session) { $recent[$session->account_id][] = $session; } return $recent;
- runningCountsFor(array $accountIds) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRunningCountsFor($query, $accountIds)); read: return $query->running()->ofAccounts($accountIds)->countedByAccount()->pluck('running_count', 'account_id')->map(fn(mixed $count) => (int) $count)->all();
- hasEndedWithId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasEndedWithId($query, $id)); read: return $query->whereKey($id)->ended()->exists();
- isRunningWithId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsRunningWithId($query, $id)); read: return $query->whereKey($id)->running()->exists();
- isRunningFor(string $sessionId, string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsRunningFor($query, $sessionId, $agentId)); read: return $query->whereKey($sessionId)->running()->ofAgents([$agentId])->exists();
- departingIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readDepartingIds($query)); read: $ids = $query->running()->departing()->limit(100)->pluck('id'); return array_values($ids->all());
- historyFor(string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHistoryFor($query, $agentId)); read: $sessions = $query->ofAgent($agentId)->newestFirst()->limit(AgentSession::HISTORY_MAXIMUM)->get()->all(); return array_values($sessions);
- liveResourceFor(string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLiveResourceFor($query, $agentId)); read: $session = $query->runningFor($agentId)->newestFirst()->first(); if ($session === null) { return null; } return $session->asResource();
- liveForAgentWithId(string $agentId, string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLiveForAgentWithId($query, $agentId, $sessionId)); read: $live = $query->runningFor($agentId)->newestFirst()->first(); if ($live?->id === $sessionId) { return $live; } return null;
- latestForAgents(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLatestForAgents($query, $ids)); read: return $query->newestOfEach($ids)->limit(count($ids))->get()->keyBy('agent_id')->all();
- runningAgentIds(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRunningAgentIds($query, $ids)); read: $identities = $query->ofAgents($ids)->running()->oncePerAgent()->limit(count($ids))->get(['agent_id']); return array_values($identities->map(fn(AgentSession $session) => $session->agent_id)->all());
- lockedForHeartbeat(string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForHeartbeat($query, $sessionId)); read: return $query->locked()->whereKey($sessionId)->with(['sessionToken', 'agent'])->firstOrFail();
- sharedLockFor(string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSharedLockFor($query, $sessionId)); read: return $query->locked()->whereKey($sessionId)->firstOrFail();
- hasLockedRunningTarget(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasLockedRunningTarget($query, $target)); read: $running = $query->locked()->runningFor($target->agentId)->whereKey($target->sessionId)->first(); return $running !== null;
- withTokensFor(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId)->withSessionToken());
- presentCount(CarbonImmutable $observedAt, PresenceWindow $window) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPresentCount($query, $observedAt, $window)); read: return $query->present($observedAt, $window)->count();
- runningForAgents(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgents($ids)->running());
- isAnyRunningFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsAnyRunningFor($query, $ids)); read: return $query->ofAgents($ids)->running()->exists();
- failedRecentFirst(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->failedRecentFirst()->limit($limit));
- withTokenDigest(string $digest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withSessionTokenAndAgent()->withSessionTokenDigest($digest));
- hasRunningFor(string $agentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasRunningFor($query, $agentId)); read: return $query->runningFor($agentId)->exists();
- hasRunningOnAccount(string $accountId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasRunningOnAccount($query, $accountId)); read: return $query->ofAccounts([$accountId])->running()->exists();
- forAgentWithId(string $agentId, string $sessionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($sessionId)->ofAgent($agentId));
- runningIdsFor(string $agentId, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRunningIdsFor($query, $agentId, $limit)); read: $running = $query->runningFor($agentId)->oldestFirst()->limit($limit); return self::idsOf($running->pluck('id')->all());

## AgentStackRecordResolver (app/Resolvers/Agents/AgentStackRecordResolver.php)
- targetsHolding(array $typeKeys) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTargetsHolding($query, $typeKeys)); read: $targets = []; $query->runningOpen()->chunkById(100, function ($records) use ($typeKeys, &$targets): void { foreach ($records as $record) { if ($record->frames->holdAnyOf($typeKeys)) { $targets[] = $record->target; } } }); return $targets;
- targetsWithBottomOtherThan(string $typeKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTargetsWithBottomOtherThan($query, $typeKey)); read: $targets = []; $query->runningOpen()->chunkById(100, function ($records) use ($typeKey, &$targets): void { foreach ($records as $record) { if (!$record->frames->hasBottomOf($typeKey)) { $targets[] = $record->target; } } }); return $targets;
- lockedFor(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedFor($query, $target)); read: $record = $query->locked()->forTarget($target)->firstOr(StackMissing::throwing()->forTarget($target->description())); $record->assertOpen($target); return $record;
- lockedAuthorizedFor(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedAuthorizedFor($query, $target)); read: $record = $query->locked()->authorizedFor($target)->firstOr(StackMissing::throwing()->forTarget($target->description())); $record->assertOpen($target); return $record;
- activeFor(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveFor($query, $target)); read: $record = $query->forTarget($target)->first(); if ($record !== null && $record->isActive()) { return new Some($record); } return None::create();
- lockedActiveAuthorizedFor(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedActiveAuthorizedFor($query, $target)); read: $record = $query->locked()->authorizedFor($target)->first(); if ($record !== null && $record->isActive()) { return new Some($record); } return None::create();
- lockedForHold(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForHold($query, $target)); read: $missing = StackMissing::throwing()->forTarget($target->description()); return $query->acrossEveryAgent()->forTarget($target)->locked()->firstOr($missing);
- lockedKeptAuthorizedFor(StackTarget $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedKeptAuthorizedFor($query, $target)); read: $missing = StackMissing::throwing()->forTarget($target->description()); return $query->authorizedFor($target)->locked()->firstOr($missing);
- authorizedFor(StackTarget $target) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->authorizedFor($target));
- tickingOpenFrom(string $stackId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->tickingOpen()->fromKey($stackId)->oldestFirst()->limit($limit));

## AgentStartChoiceResolver (app/Resolvers/Agents/AgentStartChoiceResolver.php)
- for(string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgent($agentId));
- forAgents(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForAgents($query, $ids)); read: return $query->ofAgents($ids)->get()->keyBy('agent_id')->all();

## AgentToolCallResolver (app/Resolvers/Agents/AgentToolCallResolver.php)
- newestFor(ActorReference $agent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNewestFor($query, $agent)); read: return $query->ownedBy($agent)->newestFirst()->limit(AgentToolCall::LOG_LIMIT)->get();
- pastLimitFor(ActorReference $agent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPastLimitFor($query, $agent)); read: return $query->ownedBy($agent)->newestFirst()->offset(AgentToolCall::LOG_LIMIT)->limit(AgentToolCall::LOG_LIMIT)->get();
- requiredFor(string $agentId, string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRequiredFor($query, $agentId, $id)); read: $agent = ActorReference::of(AgentResolver::oneById($agentId)->resolve()); return $query->ownedBy($agent)->whereKey($id)->option()->getOrThrow(ModelMissing::for(AgentToolCall::class, $id));

## EngineFrameTimeResolver (app/Resolvers/Agents/EngineFrameTimeResolver.php)
- settledAtFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSettledAtFor($query, $ids)); read: if ($ids === []) { return []; } return $query->ofFrames($ids)->get()->mapWithKeys(fn(EngineFrameTime $time) => [$time->frame_id => $time->settled_at])->all();

## PendingAgentMessageResolver (app/Resolvers/Agents/PendingAgentMessageResolver.php)
- countFor(ActorReference $agent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountFor($query, $agent)); read: return $query->ownedBy($agent)->count();
- lockedWaitingFor(ActorReference $agent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedWaitingFor($query, $agent)); read: $messages = $query->locked()->ownedBy($agent)->byCreatedAt()->limit(PendingAgentMessage::DELIVERY_LIMIT)->get(); return array_values($messages->all());
- lockedForReceipt(string $receiptKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForReceipt($query, $receiptKey)); read: if (!str_starts_with($receiptKey, PendingAgentMessage::RECEIPT_PREFIX)) { return null; } $prefixLength = strlen(PendingAgentMessage::RECEIPT_PREFIX); $id = substr($receiptKey, $prefixLength); return $query->locked()->whereKey($id)->first();

## VisibleAgentsResolver (app/Resolvers/Agents/VisibleAgentsResolver.php)
- forAgents(Collection $agents) [value]
    return self::construct(agents: $agents);

## SubjectResolver (app/Resolvers/Contracts/SubjectResolver.php)
- oneInScope(callable|RecordScope $scope) [value]
    
- optionalInScope(callable|RecordScope $scope) [value] [SAME QUERY AS oneInScope]
    
- manyInScope(callable|RecordScope $scope) [value] [SAME QUERY AS oneInScope]
    
- pageInScope(RecordPage $page, callable|RecordScope $scope) [value] [SAME QUERY AS oneInScope]
    

## HookCallResolver (app/Resolvers/Drivers/HookCallResolver.php)
- forHookId(string $hookId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forHookId($hookId));

## RequestLogEntryResolver (app/Resolvers/Http/RequestLogEntryResolver.php)
- page(RequestLogFilter $filter, string|null $beforeId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->tap($filter->filter(...))->olderThan($beforeId)->newestFirst()->limit($limit));
- withId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readWithId($query, $id)); read: return $query->whereKey($id)->firstOrFail();
- countMatching(RequestLogFilter $filter) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountMatching($query, $filter)); read: return $query->tap($filter->filter(...))->count();
- countAll() [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountAll($query)); read: return $query->count();

## InboxMemberResolver (app/Resolvers/Inboxes/InboxMemberResolver.php)
- activeFor(string $inboxId, ActorReference $actor) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->active()->ofInbox($inboxId)->ofActor($actor));
- active(string $inboxId, ActorReference $actor) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->active()->ofActor($actor)->ofInbox($inboxId));
- activeIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveIdsAmong($query, $ids)); read: if ($ids === []) { return []; } return array_values($query->active()->whereKey($ids)->pluck('id')->all());
- attachedInboxIdsAmong(ActorReference $actor, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAttachedInboxIdsAmong($query, $actor, $ids)); read: if ($ids === []) { return []; } return array_values($query->active()->ofActor($actor)->ofInboxes($ids)->pluck('inbox_id')->all());
- activeActorsFor(string $inboxId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveActorsFor($query, $inboxId)); read: $members = $query->active()->ofInbox($inboxId)->oldestFirst()->get(); $actors = $members->map(fn(InboxMember $member) => ActorReference::fromStored($member->actor_type, $member->actor_id)); return array_values($actors->all());
- attachedTo(array $ids, string $actorClass) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAttachedTo($query, $ids, $actorClass)); read: $type = ActorReference::storedTypeOf($actorClass); $actorIds = $query->active()->ofInboxes($inboxIds)->ofActorType($type)->inJoinOrder()->pluck('actor_id')->unique()->all(); $identities = array_map(fn(string $actorId) => ActorReference::fromStored($type, $actorId), $actorIds); return array_…
- isAttached(string $inboxId, ActorReference $actor) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsAttached($query, $inboxId, $actor)); read: return $query->active()->ofActor($actor)->ofInbox($inboxId)->exists();
- hasActiveUserIn(string $inboxId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasActiveUserIn($query, $inboxId)); read: return $query->ofInbox($inboxId)->active()->ofActorType(User::storedType())->exists();
- activeInboxIdsFor(ActorReference $actor) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveInboxIdsFor($query, $actor)); read: $inboxIds = $query->active()->ofActor($actor)->pluck('inbox_id')->all(); return self::idsOf($inboxIds);
- activeInboxIdsAmong(ActorReference $actor, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveInboxIdsAmong($query, $actor, $ids)); read: $memberships = $query->active()->ofActor($actor)->ofInboxes($ids); return self::idsOf($memberships->pluck('inbox_id')->all());

## InboxMemberSetResolver (app/Resolvers/Inboxes/InboxMemberSetResolver.php)
- forInbox(string $inboxId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofInbox($inboxId));
- isHeld(string $memberKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsHeld($query, $memberKey)); read: return $query->whereKey($memberKey)->exists();

## InboxResolver (app/Resolvers/Inboxes/InboxResolver.php)
- named(string $name) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withName($name));
- namedForAssignee(AssigneeIdentity $assignee) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->named()->whereKey($assignee->id))->refusing(AssigneeUnavailable::forActor($assignee));
- addressedTo(InboxMembers $members) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->addressedTo($members));
- oldestLockedWithExactly(InboxMembers $members) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withExactly($members)->oldestFirst());
- oldestForwardingFor(ActorReference $actor) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forwarding()->attachedTo($actor)->oldestFirst());
- notRemovingWithId(string $inboxId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->notRemoving()->whereKey($inboxId));
- namedAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->named()->whereKey($ids)->oldestFirst());
- sharedWithParentFor(Agent $agent) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSharedWithParentFor($query, $agent)); read: if (!$agent->isSubagent()) { return None::create(); } $members = InboxMembers::of([ActorReference::forAgent($agent->parent_agent_id), ActorReference::of($agent)]); return Option::fromValue($query->addressedTo($members)->first());
- namedOnPage(IdListPage $page) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->named()->oldestFirst()->onIdPage($page));

## RetainedPageResolver (app/Resolvers/Mcp/RetainedPageResolver.php)
- unexpiredWithId(string $pageId, CarbonImmutable $moment) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($pageId)->unexpiredAt($moment));

## MessageHandlingResolver (app/Resolvers/Messages/MessageHandlingResolver.php)
- forMessageAndReader(string $messageId, ActorReference $reader) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofMessage($messageId)->ofReader($reader));

## MessageReadEntryResolver (app/Resolvers/Messages/MessageReadEntryResolver.php)
- forReader(Message $message, MessageSender&MessageReceiver $reader) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofMessages([$message->id])->ofReader($reader));
- messageIdsReadBy(MessageParticipant $reader, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readMessageIdsReadBy($query, $reader, $ids)); read: $ids = $query->ofReader($reader)->ofMessages($messageIds)->pluck('message_id')->all(); return self::idsOf($ids);
- messageIdsReadByOthers(MessageParticipant $reader, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readMessageIdsReadByOthers($query, $reader, $ids)); read: $ids = $query->ofMessages($messageIds)->notOfReader($reader)->pluck('message_id')->all(); return self::idsOf($ids);
- forMessages(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofMessages($ids)->select(['message_id', 'reader_type', 'reader_id']));

## MessageResolver (app/Resolvers/Messages/MessageResolver.php)
- sentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->sentBetween($from, $until)->newestNumberFirst()->limit($limit));
- unreadIn(string $inboxId, MessageParticipant $reader, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inboxId)->unreadBy($reader)->limit($limit));
- unreadInInboxAmong(string $inboxId, MessageParticipant $reader, array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inboxId)->unreadBy($reader)->whereKey($ids)->reorder('id'));
- grantedUnansweredInInboxWithId(MessageParticipant $reader, string $inboxId, string $messageId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inboxId)->grantedUnansweredBy($reader)->whereKey($messageId));
- withId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readWithId($query, $id)); read: return $query->whereKey($id)->firstOrFail();
- isInInboxQuery(string $id, Builder $inboxes) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsInInboxQuery($query, $id, $inboxes)); read: return $query->whereKey($id)->inInboxQuery($inboxes)->exists();
- isRepliedBy(string $inboxId, int $number, MessageParticipant $sender) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsRepliedBy($query, $inboxId, $number, $sender)); read: return $query->inInbox($inboxId)->withNumber($number)->repliedToBy($sender)->exists();
- unreadCountsIn(array $inboxIds, MessageParticipant $reader) [scope]
    return new self(static fn(JournalBuilder $query) => self::readUnreadCountsIn($query, $inboxIds, $reader)); read: return $query->inInboxes($inboxIds)->unreadBy($reader)->countUnreadPerInbox()->limit(count($inboxIds))->pluck('unread_count', 'inbox_id')->map(fn(mixed $count) => intval($count))->all();
- unreadInboxIds(MessageParticipant $reader, string|null $after, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readUnreadInboxIds($query, $reader, $after, $limit)); read: $inboxes = $query->unreadBy($reader)->unreadInboxPage($after)->limit($limit)->pluck('inbox_id')->all(); return array_values($inboxes);
- grantedUnansweredAfter(MessageParticipant $reader, ReplyRecoveryCursor|null $after, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readGrantedUnansweredAfter($query, $reader, $after, $limit)); read: return array_values($query->grantedUnansweredBy($reader)->replyPage($after)->limit($limit)->get()->all());
- countUnreadIn(string $inboxId, MessageParticipant $reader) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountUnreadIn($query, $inboxId, $reader)); read: return $query->inInbox($inboxId)->unreadBy($reader)->count();
- awaitingDeliveryInTurn(MessageParticipant $reader, string $turnId, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAwaitingDeliveryInTurn($query, $reader, $turnId, $limit)); read: return $query->locked()->unreadBy($reader)->awaitingDelivery()->ofTurnOrigins($reader, $turnId)->limit($limit)->get();
- lockedInIdOrder(EloquentCollection $messages) [scope]
    return new self(static fn(JournalBuilder $query) => $query->locked()->whereKey($messages->modelKeys())->inIdOrder()->get(['id']));
- numberedIn(string $inboxId, int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inboxId)->withNumber($number));
- isUnreadBy(MessageParticipant $reader, string $messageId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsUnreadBy($query, $reader, $messageId)); read: return $query->unreadBy($reader)->whereKey($messageId)->exists();
- unreadCountFor(MessageParticipant $reader) [scope]
    return new self(static fn(JournalBuilder $query) => self::readUnreadCountFor($query, $reader)); read: return $query->unreadBy($reader)->count();
- inInboxesForAmong(ActorReference $actor, array $ids) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInboxesOf($actor)->whereKey($ids));
- inInboxWithId(string $inboxId, string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inboxId)->whereKey($id));
- unreadBy(MessageParticipant $reader, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readUnreadBy($query, $reader, $limit)); read: return $query->unreadBy($reader)->limit($limit)->get();
- idsRepliedToByOthers(MessageParticipant $reader, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIdsRepliedToByOthers($query, $reader, $ids)); read: $ids = $query->replying($messageIds)->whereNotSender($reader)->pluck('target_message_id')->all(); return self::idsOf($ids);

## UploadResolver (app/Resolvers/Messages/UploadResolver.php)
- unsentAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->unsent());

## NotificationChangeResolver (app/Resolvers/Notifications/NotificationChangeResolver.php)
- between(string $scopeId, int $afterVersion, int $throughVersion, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofScope($scopeId)->versionedBetween($afterVersion, $throughVersion)->inVersionOrder()->limit($limit));
- oldestVersionFor(string $scopeId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOldestVersionFor($query, $scopeId)); read: $version = $query->ofScope($scopeId)->min('version'); return Option::fromValue($version === null ? null : (int) $version);

## NotificationReceiptResolver (app/Resolvers/Notifications/NotificationReceiptResolver.php)
- visibleInScope(string $scopeId, int|null $beforeSequence, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inScope($scopeId)->visible()->beforeSequence($beforeSequence)->newestSequenceFirst()->with('occurrence')->limit($limit));
- unreadThrough(string $scopeId, int $afterSequence, int $through, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inScope($scopeId)->unread()->visible()->inSequenceRange($afterSequence, $through)->inSequenceOrder()->limit($limit));
- inScopeWithId(string $scopeId, string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->inScope($scopeId)->whereKey($id));
- allForTarget(string $scopeId, string $targetKey, string $targetId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inScope($scopeId)->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId))->limit($limit));
- forTarget(string $scopeId, string $targetKey, string $targetId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inScope($scopeId)->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId)));
- visibleWithTargetIn(string $scopeId, string $targetKey, Builder $ids, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readVisibleWithTargetIn($query, $scopeId, $targetKey, $ids, $limit)); read: $receipts = $query->inScope($scopeId)->visible()->ofOccurrences(NotificationOccurrence::query()->targeting($targetKey, $ids))->limit($limit)->get(); return array_values($receipts->all());
- amongWithOccurrences(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAmongWithOccurrences($query, $ids)); read: if ($ids === []) { return []; } return $query->whereKey($ids)->with('occurrence')->get()->keyBy('id')->all();

## NotificationScopeResolver (app/Resolvers/Notifications/NotificationScopeResolver.php)
- for(string $key, ActorReference $recipient) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRecipient($key, $recipient));
- userFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readUserFor($query, $id)); read: $scope = $query->whereKey($id)->ofUsers()->first(); return Option::fromValue($scope?->recipient_id);
- pendingMarkAllIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readPendingMarkAllIds($query)); read: $ids = $query->pendingMarkAll()->limit(self::PENDING_MARK_ALL_LIMIT)->pluck('id'); return array_values($ids->all());
- lockedFor(string $key, ActorReference $recipient) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedFor($query, $key, $recipient)); read: return $query->locked()->ofRecipient($key, $recipient)->firstOrFail();

## OutputAssessmentResolver (app/Resolvers/Processes/OutputAssessmentResolver.php)
- latestFor(SegmentRun $segment) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSegment($segment));

## OutputChunkResolver (app/Resolvers/Processes/OutputChunkResolver.php)
- pageAfter(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPageAfter($query, $id)); read: return $query->afterId($id)->limit(self::PAGE_SIZE_LIMIT)->get();
- newestForSegment(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSegmentRun($runId)->byOffsetDescending());
- forSegmentRunsAtMost(array $ids, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSegmentRuns($ids)->limit($limit));

## ProcessEventResolver (app/Resolvers/Processes/ProcessEventResolver.php)
- atSequence(ProcessRun $run, int $sequence) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRun($run)->atSequence($sequence));
- nextSequenceFor(ProcessRun $run) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextSequenceFor($query, $run)); read: return (int) $query->ofRun($run)->max('sequence') + 1;
- atSequenceFor(ProcessRun $run, int $sequence) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAtSequenceFor($query, $run, $sequence)); read: return $query->ofRun($run)->atSequence($sequence)->option();

## ProcessOutputResolver (app/Resolvers/Processes/ProcessOutputResolver.php)
- forRun(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRun($runId));
- byNumber(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->numbered($number));
- hasMovedOnFor(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasMovedOnFor($query, $runId)); read: return $query->ofRun($runId)->movedOn()->exists();

## ProcessRunResolver (app/Resolvers/Processes/ProcessRunResolver.php)
- forAnyoneWithId(string $runId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->acrossProjects()->whereKey($runId));
- newestForActor(string $actorId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->ofActorId($actorId)->newestFirst()->withAllSegments()->limit($limit));
- lockedForAnyActor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForAnyActor($query, $id)); read: return $query->locked()->acrossActors()->acrossProjects()->whereKey($id)->firstOrFail();
- unfinishedInProject(string $projectId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->inProject($projectId)->unfinished()->limit($limit));
- silentSince(CarbonImmutable $moment, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->silentSince($moment)->limit($limit));
- silentSinceWithId(CarbonImmutable $moment, string $runId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->silentSince($moment)->whereKey($runId));
- ownedAmong(ActorReference $actor, array $ids, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($actor)->whereKey($ids)->limit($limit));
- forAdmission(ActorReference $actor, string $requestKey) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($actor)->ofAdmission($requestKey));
- withAllSegmentsAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->withAllSegments()->whereKey($ids)->limit(count($ids)));
- callerIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCallerIdsAmong($query, $ids)); read: $runIds = $query->whereKey($ids)->limit(count($ids))->pluck('id')->all(); return self::idsOf($runIds);
- ownedWithId(ActorReference $actor, string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($actor)->whereKey($id));
- forAnyoneInProjectWithId(string $runId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->whereKey($runId));
- isFullyReadable(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsFullyReadable($query, $runId)); read: return $query->forActor()->whereKey($runId)->exists();
- forAnyoneAmong(array $ids, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->whereKey($ids)->limit($limit));
- withAllSegmentsById(array $ids) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->withAllSegments()->whereKey($ids));

## ReaderPositionResolver (app/Resolvers/Processes/ReaderPositionResolver.php)
- forPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose) [scope]
    return new self(static fn(JournalBuilder $query) => $query->forPurpose($segment, $revision, $purpose)->sole());
- newestForSegment(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSegmentRun($runId)->newestUpdatedFirst());
- liveForSegment(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSegmentRun($runId)->withPurpose(PositionPurpose::Live));

## ReaderProofResolver (app/Resolvers/Processes/ReaderProofResolver.php)
- forReaderRevisionWithId(string $revisionId, string $proofId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofReaderRevision($revisionId)->whereKey($proofId));

## ReaderRevisionResolver (app/Resolvers/Processes/ReaderRevisionResolver.php)
- forShellRequest(string $requestId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));
- forShellRequestWithId(string $requestId, string $readerId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofShellRequest($requestId)->whereKey($readerId));

## ResultReceiptResolver (app/Resolvers/Processes/ResultReceiptResolver.php)
- current(string $receiptId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->current()->whereKey($receiptId));
- currentForSegment(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->current()->ofSegmentRun($runId));

## RunOutcomeResolver (app/Resolvers/Processes/RunOutcomeResolver.php)
- forRun(ProcessRun $run) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAttempt($run->attempt_id));
- forAttempt(string $attemptId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAttempt($attemptId));
- versionFor(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readVersionFor($query, $runId)); read: return (int) $query->ofRun($runId)->max('version');
- newestNumberedForActor(string $actorId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNewestNumberedForActor($query, $actorId)); read: $numberedRunIds = ProcessOutput::query()->acrossProjects()->runIds(); $actorRunIds = ProcessRun::query()->acrossActors()->ofActorId($actorId)->ids(); $newest = $query->ofRunsIn($numberedRunIds)->ofRunsIn($actorRunIds)->max('created_at'); if ($newest === null) { return null; } return Carb…

## SegmentRunResolver (app/Resolvers/Processes/SegmentRunResolver.php)
- hasAnyFor(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyFor($query, $runId)); read: return $query->ofProcessRun($runId)->exists();
- newestNodeFor(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNewestNodeFor($query, $runId)); read: return $query->ofProcessRun($runId)->startedLastFirst()->firstOrFail()->syntax_node;
- withOutputSince(CarbonImmutable $since, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withOutputSince($since)->limit($limit));
- endedUnassessedFor(ProcessRun $run, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->endedUnassessedOf($run)->limit($limit));
- operationFor(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOperationFor($query, $runId)); read: return (string) $query->whereKey($runId)->value('operation');
- forRunAtMost(string $runId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRuns([$runId])->limit($limit));
- sampledEndCodesFor(ShellRequest $request) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSampledEndCodesFor($query, $request)); read: return self::endCodesOfSamples($query, $request);
- forRunsAtMost(array $ids, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRuns($ids)->limit($limit));
- forRunAt(string $runId, int $node, int $attempt) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProcessRun($runId)->atNode($node)->withAttempt($attempt));
- latestAttemptAt(string $runId, int $node) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProcessRun($runId)->atNode($node)->newestAttemptFirst());

## PermissionRevocationResolver (app/Resolvers/Profiles/PermissionRevocationResolver.php)
- afterRevocations(ShellPermissions $permissions) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAfterRevocations($query, $permissions)); read: $revocations = []; // The revocations come a chunk at a time; each narrows the permissions in the order they were made. $query->ofSource($permissions->source)->chunkById(200, function (Collection $chunk) use (&$revocations): void { array_push($revocations, ...$chunk->all()); }); $narrowed …

## ProfileDraftEditResolver (app/Resolvers/Profiles/ProfileDraftEditResolver.php)
- after(ProfileDraft $draft, int $version, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->afterVersion($draft, $version)->limit($limit));

## ProfileDraftResolver (app/Resolvers/Profiles/ProfileDraftResolver.php)
- forProfile(ProfileKey $profile) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->with('currentRevision')->ofProfile($profile));
- forProfileOrNew(ProfileKey $profile) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForProfileOrNew($query, $profile)); read: $existing = $query->with('currentRevision')->ofProfile($profile)->first(); return $existing ?? ProfileDraft::createForProfile($profile);
- lockedFor(ProfileKey $profile) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForProfiles($query, [$profile->key])[$profile->key]);
- lockedForProfiles(array $profiles) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForProfiles($query, $profiles)); read: return $query->locked()->ofProfiles($profiles)->inProfileOrder()->with('currentRevision')->get()->keyBy('profile_key')->all();

## ProfileResolver (app/Resolvers/Profiles/ProfileResolver.php)
- byKey(ProfileKey $key) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withKey($key))->refusing(ProfileMissing::for($key));
- current() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->listed()->unretired()->inKeyOrder());
- currentWithKeys(array $keys) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withKeys($keys)->unretired()->inKeyOrder());
- listed(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->listed()->inKeyOrder()->limit($limit));
- hasCurrent(ProfileKey $key) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasCurrent($query, $key)); read: return $query->withKey($key)->unretired()->exists();
- lockedForScriptWork(ProfileKey $profile, ActorReference $actor) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForScriptWork($query, $profile, $actor)); read: $record = $query->locked()->withKey($profile)->firstOr(ProfileMissing::throwing()->for($profile)); if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($actor)) { ScriptEditorBindingResolver::boundEditorFor($profile, $actor)->resolve(); } return $record;

## ProfileRevisionResolver (app/Resolvers/Profiles/ProfileRevisionResolver.php)
- currentFor(Profile $profile) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProfile($profile)->whereKey($profile->current_revision_id))->refusing(ProfileMissing::for($profile->key));
- numbered(Profile $profile, int $revision) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNumbered($query, $profile, $revision)); read: return $query->ofProfile($profile)->atRevision($revision)->firstOrFail();
- currentSources(array $keys) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCurrentSources($query, $keys)); read: if ($keys === []) { return []; } $found = $query->currentOfProfiles($keys)->select(['profiles.key as profile_key', 'profile_revisions.script_source'])->get()->mapWithKeys(fn(ProfileRevision $revision) => [(string) $revision->getAttribute('profile_key') => $revision->script_source])->all(); $without…
- nextRevisionFor(Profile $profile) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextRevisionFor($query, $profile)); read: return (int) $query->ofProfile($profile)->max('revision') + 1;

## ProfileRevisionRetirementResolver (app/Resolvers/Profiles/ProfileRevisionRetirementResolver.php)
- isRetired(ProfileKey $key, int $revision) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsRetired($query, $key, $revision)); read: return $query->ofRevision($key, $revision)->exists();

## ProfileRunResolver (app/Resolvers/Profiles/ProfileRunResolver.php)
- lockedForStep(string $runId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForStep($query, $runId)); read: return $query->locked()->acrossActors()->whereKey($runId)->firstOrFail();
- withIdAndResults(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->withResults()->whereKey($id));

## ScriptEditorBindingResolver (app/Resolvers/Profiles/ScriptEditorBindingResolver.php)
- forAgent(ProfileKey $profile, ActorReference $actor) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->current()->forProfile($profile)->ofAgent($actor->id))->refusing(ProfileDraftRefused::scriptEditorNotBound());
- currentFor(ProfileKey $profile, string $owner) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->current()->forProfile($profile)->ofOwner($owner));
- currentForAgent(string $agent) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->current()->ofAgent($agent));
- forInbox(string $inbox) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofInbox($inbox));
- isEditorInbox(string $inbox) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsEditorInbox($query, $inbox)); read: return $query->ofInbox($inbox)->exists();
- hasCurrentInbox(string $position, string $owner, string $inbox) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasCurrentInbox($query, $position, $owner, $inbox)); read: return $query->whereKey($position)->current()->ofOwner($owner)->ofInbox($inbox)->exists();
- dueBefore(CarbonImmutable $now) [scope]
    return new self(static fn(JournalBuilder $query) => self::readDueBefore($query, $now)); read: $due = $query->current()->running()->dueAt($now)->oldestDueFirst()->limit(self::DUE_LIMIT)->get(); return array_values($due->all());
- inboxIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readInboxIds($query)); read: return $query->select('inbox_id');
- agentIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readAgentIds($query)); read: return $query->select('agent_id');
- hasSaveMessageReached(ScriptEditorBinding $binding) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasSaveMessageReached($binding)); read: $messageId = $binding->save_message_id; $session = AgentSessionResolver::liveFor($binding->agent_id)->optional()->resolve(); if ($messageId === null || $session->isEmpty()) { return false; } $found = SessionTurnResolver::liveFor($session->get()->id)->optional()->resolve(); if ($found->isEmpty()) …
- boundEditorFor(ProfileKey $profile, ActorReference $actor) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBoundEditorFor($query, $profile, $actor)); read: $unbound = ProfileDraftRefused::throwing()->scriptEditorNotBound(); return $query->locked()->current()->forProfile($profile)->ofAgent($actor->id)->firstOr($unbound);

## HostMachineFolderResolver (app/Resolvers/Projects/HostMachineFolderResolver.php)
- linked() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->linked()->newestFirst()->limit(100));
- linkedWithId(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->linked()->whereKey($id));
- linkedForProject(string $projectId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->linked()->ofProject($projectId));
- linkedByKeyDigest(string $digest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->linked()->withKeyDigest($digest));

## ProjectExportAttemptResolver (app/Resolvers/Projects/ProjectExportAttemptResolver.php)
- openForActor() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->open()->limit(50));
- waitingByDigest(string $codeDigest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
- isWaitingFor(string $codeDigest) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsWaitingFor($query, $codeDigest)); read: $attempt = $query->acrossActors()->waitingOn($codeDigest)->first(); return $attempt !== null && $attempt->isLive();
- folderReportStatus(string $codeDigest) [scope]
    return new self(static fn(JournalBuilder $query) => self::readFolderReportStatus($query, $codeDigest)); read: $attempt = $query->acrossActors()->reportedWith($codeDigest)->option(); return $attempt->map(self::reportStatusOf(...))->getOrElse(FolderReportStatus::Unavailable);
- liveForActor() [scope]
    return new self(static fn(JournalBuilder $query) => self::readLiveForActor($query)); read: $newest = $query->newestFirst()->first(); if ($newest !== null && $newest->isLive()) { return $newest; } return null;

## ProjectFolderResolver (app/Resolvers/Projects/ProjectFolderResolver.php)
- forProject(string $projectId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProject($projectId));
- forExport(string $export) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofExport($export));
- readyForProject(string $projectId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProject($projectId)->ready());
- forExports(array $exports) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForExports($query, $exports)); read: return $query->ofExports($exports)->with('project')->limit(count($exports))->get()->keyBy('export_id')->all();
- hasWorktreesIn(string $projectId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasWorktreesIn($query, $projectId)); read: return $query->ofProject($projectId)->ready()->allowingWorktrees()->exists();
- readyForProjects(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readReadyForProjects($query, $ids)); read: return $query->ofProjects($ids)->ready()->limit(count($ids))->get()->keyBy('project_id')->all();

## ProjectResolver (app/Resolvers/Projects/ProjectResolver.php)
- listed() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
- cataloguePage(string|null $afterId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inIdOrder()->afterId($afterId)->limit($limit));
- withKey(string $key) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withKey($key));
- localWhenMade() [scope]
    return new self(static fn(JournalBuilder $query) => self::readLocalWhenMade($query)); read: return Option::fromValue($query->withKey(Project::localKey())->first());
- labelsFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLabelsFor($query, $ids)); read: return $query->whereKey($ids)->limit(max(count($ids), 1))->pluck('label', 'id')->all();
- existsWithKey(string $key) [scope]
    return new self(static fn(JournalBuilder $query) => self::readExistsWithKey($query, $key)); read: return $query->withKey($key)->exists();

## ProjectWorktreeResolver (app/Resolvers/Projects/ProjectWorktreeResolver.php)
- forAgentIn(string $projectId, string $agentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAgentIn($projectId, $agentId));
- removingByOperation(string $treeId, string $operationId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($treeId)->removing()->forOperation($operationId));
- pageForProject(string $projectId, int $page) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPageForProject($query, $projectId, $page)); read: $query = $query->inProject($projectId)->with('agent')->newestFirst(); $total = $query->count(); $last = max(1, (int) ceil($total / self::PAGE_SIZE_LIMIT)); return $query->paginate(self::PAGE_SIZE_LIMIT, page: min($page, $last), total: $total);
- hasRetainedIn(string $projectId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasRetainedIn($query, $projectId)); read: return $query->inProject($projectId)->retained()->exists();
- pendingRemovals() [scope]
    return new self(static fn(JournalBuilder $query) => self::readPendingRemovals($query)); read: $pending = $query->removing()->limit(self::REMOVAL_SWEEP_LIMIT)->get(); return array_values($pending->all());

## AssignmentRecordResolver (app/Resolvers/Records/AssignmentRecordResolver.php)
- forRecords(string $type, array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withoutGlobalScope(SignedInScope::class)->ofRecordIds($type, $ids));
- holdersFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHoldersFor($query, $ids)); read: return $query->withoutGlobalScope(SignedInScope::class)->whereKey($ids)->get()->mapWithKeys(fn(AssignmentRecord $assignment) => [$assignment->id => $assignment->to_assignment->holder()])->all();
- assignmentsFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAssignmentsFor($query, $ids)); read: return $query->withoutGlobalScope(SignedInScope::class)->whereKey($ids)->get()->mapWithKeys(fn(AssignmentRecord $assignment) => [$assignment->id => $assignment->to_assignment])->all();
- forRecord(RecordIdentity $record) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forRecord($record));
- forAnyRecordsOldest(array $idsByType, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofAnyRecords($idsByType)->limit($limit)->oldestFirst());
- heldOrSharedRecordIds(AssigneeIdentity $holder, array $shared, string $type, string|null $after, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHeldOrSharedRecordIds($query, $holder, $shared, $type, $after, $limit)); read: $ordered = $query->heldOrShared($holder, $shared)->withRecordType($type)->byRecordId()->limit($limit); return self::idsAfter($ordered, $after);
- heldForRetirement(AssigneeIdentity $holder) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->heldForRetirement($holder)->oldestFirst());

## LinkResolver (app/Resolvers/Records/LinkResolver.php)
- between(Model $source, Model $target) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->between($source, $target));
- touchingKey(Model $source, string $targetType, string $targetId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->touching($source)->touchingKey($targetType, $targetId));
- touching(Model $record, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->touching($record)->limit($limit));
- fromRecordToType(Model $record, string $type) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->fromRecordToType($record, $type));
- touchingKeyOldest(string $type, string $id, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->touchingKey($type, $id)->oldestFirst()->limit($limit));
- touchingAll(Model $record) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->touching($record));

## PendingFactDeliveryResolver (app/Resolvers/Records/PendingFactDeliveryResolver.php)
- lockedDue(array|null $ids, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedDue($query, $ids, $limit)); read: $query = $query->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit)->lock('for update skip locked'); if ($ids !== null) { $query->whereKey($ids); } return array_values($query->get()->all());

## SettingsRecordResolver (app/Resolvers/Records/SettingsRecordResolver.php)
- sharedRuntimeForOwner(string $owner) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner));
- isStorageReady() [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsStorageReady($query)); read: $model = $query->getModel(); return $model->getConnection()->getSchemaBuilder()->hasTable($model->getTable());
- sharedRuntimeForOwners(array $owners) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSharedRuntimeForOwners($query, $owners)); read: return $query->ofOwners($owners)->limit(count($owners))->get()->keyBy('owner')->all();
- lockedForOwner(string $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForOwner($query, $owner)); read: return $query->locked()->ownedBy($owner)->firstOrFail();

## ScriptTemplateResolver (app/Resolvers/Scripts/ScriptTemplateResolver.php)
- lockedForChange(RecordIdentity $template) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForChange($query, $template)); read: return $query->locked()->whereKey($template->id)->firstOrFail();

## ScriptTestRunResolver (app/Resolvers/Scripts/ScriptTestRunResolver.php)
- recentFor(ProfileKey $profile, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readRecentFor($query, $profile, $limit)); read: $runs = $query->with('steps')->ofProfile($profile)->newestFirst()->limit($limit)->get(); return array_values($runs->map(fn(ScriptTestRun $run) => $run->asResource())->all());

## SessionPolicyResolver (app/Resolvers/Sessions/SessionPolicyResolver.php)
- frozenFor(string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readFrozenFor($query, $sessionId)); read: return $query->ofSession($sessionId)->firstOr(StartRefused::throwing()->withoutFrozenPolicy($sessionId));
- forSession(string $sessionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSession($sessionId));
- isFrozenFor(string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsFrozenFor($query, $sessionId)); read: return $query->ofSession($sessionId)->exists();

## SessionProjectResolver (app/Resolvers/Sessions/SessionProjectResolver.php)
- forSession(string $sessionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSession($sessionId)->mainFirst());
- holderSessionIds(string $projectId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHolderSessionIds($query, $projectId)); read: return array_values($query->holding($projectId)->pluck('session_id')->all());
- hasVersion(SessionProjectVersion $version) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasVersion($query, $version)); read: return $query->ofSession($version->sessionId)->holding($version->projectId)->whereKey($version->recordId)->atRevision($version->revision)->exists();
- hasProject(string $sessionId, string $projectId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasProject($query, $sessionId, $projectId)); read: return $query->ofSession($sessionId)->holding($projectId)->exists();

## SessionSwitchResolver (app/Resolvers/Sessions/SessionSwitchResolver.php)
- for(AgentSession $session) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSession($session->id));

## SessionTurnResolver (app/Resolvers/Sessions/SessionTurnResolver.php)
- forSessions(array $ids, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSessions($ids)->oldestFirst()->limit($limit));
- reservedWithId(string $turnId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($turnId)->reserved());
- withIdInSession(string $requestId, string $sessionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($requestId)->ofSession($sessionId));
- liveFor(string $sessionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->liveOf($sessionId));
- unwatchedIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readUnwatchedIds($query)); read: $before = CarbonImmutable::now()->subMinute(); $ids = $query->unwatchedSince($before)->oldestFirst()->limit(100)->pluck('id'); return array_values($ids->all());
- hasAnyInSession(string $sessionId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyInSession($query, $sessionId)); read: return $query->ofSession($sessionId)->exists();
- admittedLiveSessionIds() [scope]
    return new self(static fn(JournalBuilder $query) => self::readAdmittedLiveSessionIds($query)); read: $ids = $query->inLiveSessions()->pluck('session_id')->map(strval(...))->all(); $uniqueIds = array_unique($ids); return array_values($uniqueIds);
- countCreatedSince(CarbonImmutable $since) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountCreatedSince($query, $since)); read: return $query->createdSince($since)->count();

## StopCheckResolver (app/Resolvers/Sessions/StopCheckResolver.php)
- passedUncertified(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withoutGlobalScope(AgentSessionScope::class)->inState(StopCheckStatus::Passed)->uncertified()->oldestFirst()->limit($limit));
- forStop(StopIdentity $stop) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withoutGlobalScope(AgentSessionScope::class)->ofStop($stop));
- agentFor(StopCheckReference $attempt) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAgentFor($query, $attempt)); read: $sessionId = $query->withoutGlobalScope(AgentSessionScope::class)->findOrFail($attempt->attemptId)->session_id; return ActorReference::ofClass(Agent::class, AgentSessionResolver::oneById($sessionId)->resolve()->agent_id);
- withIdAndResults(string $attemptId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->withResults()->whereKey($attemptId));

## TurnDispatchResolver (app/Resolvers/Sessions/TurnDispatchResolver.php)
- claimed(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->claimed()->limit($limit));
- nextDue() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->due()->oldestDueFirst()->lock('for update skip locked'));
- withIdHeldBy(string $id, string $claim) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->heldBy($claim));

## TurnOriginReceiptResolver (app/Resolvers/Sessions/TurnOriginReceiptResolver.php)
- matchingKeys(SessionTurn $turn, array $keys) [scope]
    return new self(static fn(JournalBuilder $query) => self::readMatchingKeys($query, $turn, $keys)); read: $found = $query->forOrigins($turn, $keys)->limit(count($keys))->pluck('origin_key')->all(); $origins = array_map(strval(...), $found); return array_values($origins);

## UserPresenceResolver (app/Resolvers/Sessions/UserPresenceResolver.php)
- forUser(string $userId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofUser($userId));
- countFreshAmong(CarbonImmutable $observedAt, PresenceWindow $window, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountFreshAmong($query, $observedAt, $window, $ids)); read: return $query->freshAt($observedAt, $window)->ofUsers($ids)->count();

## SetupRunResolver (app/Resolvers/Setups/SetupRunResolver.php)
- ownedWithId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOwnedWithId($query, $id)); read: return $query->whereKey($id)->firstOrFail();
- setupKeysForOwner() [scope]
    return new self(static fn(JournalBuilder $query) => self::readSetupKeysForOwner($query)); read: return array_values($query->limit(SetupRun::MOST_SETUPS)->pluck('setup_key')->all());
- openRunIdsForOwner() [scope]
    return new self(static fn(JournalBuilder $query) => self::readOpenRunIdsForOwner($query)); read: $runs = $query->stillOpen()->inSetupOrder()->limit(SetupRun::MOST_SETUPS); return array_values($runs->pluck('id')->all());
- forOwnerLocked(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForOwnerLocked($query, $id)); read: return $query->locked()->whereKey($id)->firstOrFail();

## ShareAuditResolver (app/Resolvers/Sharing/ShareAuditResolver.php)
- pageFor(Share $share, string|null $after, int $records) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofShare($share)->newestFirst()->olderThanWhenNamed($after)->limit($records + 1));
- pastRetention(CarbonImmutable $now, int $most) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->pastRetentionAt($now)->oldestFirst()->limit($most));

## ShareGatewayConfigurationResolver (app/Resolvers/Sharing/ShareGatewayConfigurationResolver.php)
- enabledWithId(string $configurationId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->enabled()->whereKey($configurationId))->refusing(ShareGatewayUnavailable::forConfiguration($configurationId));
- defaultsOtherThan(string $configurationId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->markedDefault()->whereKeyNot($configurationId));
- allById(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->oldestFirst());
- usableDefault() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->enabled()->markedDefault())->refusing(ShareGatewayUnavailable::noDefault());
- allRevisions() [scope]
    return new self(static fn(JournalBuilder $query) => self::readAllRevisions($query)); read: $revisions = $query->newestFirst()->get(); return array_values($revisions->all());
- gatewayKeysFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readGatewayKeysFor($query, $ids)); read: $gatewayKeys = $query->whereKey($ids)->pluck('gateway_key', 'id')->all(); return array_map(strval(...), $gatewayKeys);
- nextVersionFor(string $gatewayKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextVersionFor($query, $gatewayKey)); read: return (int) $query->forGateway($gatewayKey)->max('configuration_version') + 1;
- gatewayKeyFor(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readGatewayKeyFor($query, $configurationId)); read: return $query->findOrFail($configurationId)->gateway_key;

## ShareGatewayEndpointResolver (app/Resolvers/Sharing/ShareGatewayEndpointResolver.php)
- runningFor(ShareGatewayConfiguration $configuration, string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofConfiguration($configuration->id)->ofRun($runId)->stillRunning()->newestVersionFirst());
- runningForOtherRuns(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->notOfRun($runId)->stillRunning());
- openForRun(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRun($runId)->open()->oldestFirst()->limit(Share::LIVE_LIMIT));
- forConfigurationVersionAndRun(string $configurationId, int $version, string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofConfiguration($configurationId)->atVersion($version)->ofRun($runId))->refusing(GatewayLeaseRefused::forEndpoint($configurationId, $version));
- hasAnyRunningFor(ShareGatewayConfiguration $configuration) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyRunningFor($query, $configuration)); read: return $query->ofConfiguration($configuration->id)->stillRunning()->exists();
- nextVersionFor(ShareGatewayConfiguration $configuration) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextVersionFor($query, $configuration)); read: return (int) $query->ofConfiguration($configuration->id)->max('endpoint_version') + 1;
- newestRunningFor(string $configurationId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofConfiguration($configurationId)->stillRunning()->newestVersionFirst());

## ShareGatewayOperationResolver (app/Resolvers/Sharing/ShareGatewayOperationResolver.php)
- unfinishedOpensFor(string $configurationId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unfinished()->ofConfiguration($configurationId)->ofType(GatewayOperationType::Open));
- unfinishedClaimedByOtherThan(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unfinished()->claimedByOtherThan($runId));
- nextClaimable() [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextClaimable($query)); read: $shareGatewayOperationValue = $query->claimable()->oldestFirst()->value('id'); return Option::fromValue($shareGatewayOperationValue)->map(strval(...));
- configurationsWaitingToOpen(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readConfigurationsWaitingToOpen($query, $ids)); read: $configurationIds = $query->unfinished()->ofConfigurations($ids)->ofType(GatewayOperationType::Open)->pluck('share_gateway_configuration_id')->all(); $unique = array_unique($configurationIds); return array_values($unique);

## ShareInstallationResolver (app/Resolvers/Sharing/ShareInstallationResolver.php)
- hasLiveRun() [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasLiveRun($query)); read: return $query->named(ShareInstallation::NAME)->leasedNow()->exists();

## ShareMemberResolver (app/Resolvers/Sharing/ShareMemberResolver.php)
- currentFor(Share $share) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofScope($share)->stillApproved()->oldestFirst());
- approvedLinkIdsFor(Share $share) [scope]
    return new self(static fn(JournalBuilder $query) => self::readApprovedLinkIdsFor($query, $share)); read: $linkIds = $query->ofScope($share)->stillApproved()->pluck('link_id')->all(); $approvedIds = array_map(strval(...), $linkIds); return array_values($approvedIds);
- isApprovedInLiveShare(RecordIdentity $record) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsApprovedInLiveShare($query, $record)); read: $members = $query->targeting($record)->stillApproved()->limit(Share::LIVE_LIMIT)->get(['share_id', 'scope_version']); $shareIds = $members->pluck('share_id')->all(); $unique = array_unique($shareIds); $ids = array_values($unique); $scopeOfShare = ShareResolver::liveScopeVersions($ids)->res…
- isApprovedOverLiveLink(Share $share, RecordIdentity $source, RecordIdentity $target) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsApprovedOverLiveLink($query, $share, $source, $target)); read: $linkIds = $query->ofScope($share)->stillApproved()->fromSource($source)->targeting($target)->limit(1)->pluck('link_id')->all(); return $linkIds !== [] && Link::query()->whereKey($linkIds)->exists();
- approvedTargetsFrom(Share $share, RecordIdentity $source) [scope]
    return new self(static fn(JournalBuilder $query) => self::readApprovedTargetsFrom($query, $share, $source)); read: $grouped = []; $members = $query->ofScope($share)->stillApproved()->fromSource($source)->get(['target_type', 'target_id']); foreach ($members as $member) { $grouped[$member->target_type][] = $member->target; } return $grouped;

## SharePreviewResolver (app/Resolvers/Sharing/SharePreviewResolver.php)
- openFor(string $ownerUserId, RecordIdentity $root) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOpenFor($query, $ownerUserId, $root)); read: $sharePreview = $query->ownedBy($ownerUserId)->ofRoot($root)->stillOpen()->newestFirst()->first(); return Option::fromValue($sharePreview);

## ShareResolver (app/Resolvers/Sharing/ShareResolver.php)
- pastDeadline(int $most) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->pastDeadline()->oldestFirst()->limit($most));
- proposedWithId(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->proposedNow())->refusing(ShareProposalUnavailable::for($id));
- liveFor(RecordIdentity $root) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRoot($root)->liveNow()->newestFirst());
- filteredNewestFirst(ShareListFilters $filters, int $records) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->newestFirst()->filteredBy($filters)->limit($records + 1));
- grantedBy(string $ownerUserId, string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->grantedByOwner($ownerUserId));
- reopenableConfigurations() [scope]
    return new self(static fn(JournalBuilder $query) => self::readReopenableConfigurations($query)); read: $configurationIds = $query->liveNow()->throughGateway()->limit(Share::LIVE_LIMIT)->pluck('share_gateway_configuration_id')->all(); $ids = array_map(strval(...), $configurationIds); $unique = array_unique($ids); return array_values($unique);
- hasAnyLiveOn(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyLiveOn($query, $configurationId)); read: return $query->liveNow()->servedBy($configurationId)->exists();
- proposedCount() [scope]
    return new self(static fn(JournalBuilder $query) => self::readProposedCount($query)); read: return $query->proposedNow()->count();
- proposedBy(ActorReference $requester) [scope]
    return new self(static fn(JournalBuilder $query) => self::readProposedBy($query, $requester)); read: return array_values($query->requestedBy($requester)->newestFirst()->limit(Share::PROPOSED_LIMIT)->get()->all());
- liveCount() [scope]
    return new self(static fn(JournalBuilder $query) => self::readLiveCount($query)); read: return $query->liveNow()->count();
- openProposalsFor(RecordIdentity $root) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOpenProposalsFor($query, $root)); read: $shares = $query->ofRoot($root)->proposedNow()->newestFirst()->limit(Share::PROPOSED_LIMIT)->get(); return array_values($shares->all());
- forTokenDigest(string $digest) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForTokenDigest($query, $digest)); read: $share = $query->acrossProjects()->openedByDigest($digest)->first(['id', 'status', 'scope_version', 'expires_at']); return Option::fromValue($share);
- lockedAwaitingGatewayFor(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedAwaitingGatewayFor($query, $configurationId)); read: $shares = $query->locked()->servedBy($configurationId)->awaitingGateway()->oldestFirst()->limit(Share::LIVE_LIMIT)->get(); return array_values($shares->all());
- lockedOpenFor(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedOpenFor($query, $configurationId)); read: $shares = $query->locked()->servedBy($configurationId)->stillOpen()->oldestFirst()->limit(Share::LIVE_LIMIT)->get(); return array_values($shares->all());
- lockedPendingFor(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedPendingFor($query, $configurationId)); read: $shares = $query->locked()->servedBy($configurationId)->inState(ShareStatus::Pending)->oldestFirst()->limit(Share::LIVE_LIMIT)->get(); return array_values($shares->all());
- liveScopeVersions(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLiveScopeVersions($query, $ids)); read: return $query->whereKey($ids)->liveNow()->pluck('scope_version', 'id')->map(fn(mixed $version) => (int) $version)->all();
- openFor(string $configurationId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOpenFor($query, $configurationId)); read: $shares = $query->servedBy($configurationId)->stillOpen()->oldestFirst()->limit(Share::LIVE_LIMIT)->get(); return array_values($shares->all());

## ClassificationRuleResolver (app/Resolvers/Shell/ClassificationRuleResolver.php)
- forRule(Project $project, ShellRule $rule) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inProject($project->id)->ofRule($rule->scope, $rule->id));
- withProjectById(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->withProject()->whereKey($id));
- activeWithRevision(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->active()->withActiveRevision()->limit($limit));

## EvidencePermitResolver (app/Resolvers/Shell/EvidencePermitResolver.php)
- forRequestWithId(string $permitId, string $requestId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($permitId)->ofShellRequest($requestId));
- newestConsumedSampling(ShellRequest $request) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->sampling($request)->newestConsumedFirst());

## EvidenceReadResolver (app/Resolvers/Shell/EvidenceReadResolver.php)
- forRunReadBy(ProcessRun $run, ActorReference $reader, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRunReadBy($run, $reader)->limit($limit));

## ModuleRuleBundleResolver (app/Resolvers/Shell/ModuleRuleBundleResolver.php)
- forBundle(Project $project, RuleBundle $bundle) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inProject($project->id)->ofBundle($bundle));
- atMost(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->limit($limit));

## RuleProposalResolver (app/Resolvers/Shell/RuleProposalResolver.php)
- requestedBy(Project $project, ActorReference $author, string $requestId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inProject($project->id)->requestedBy($author, $requestId));
- forShellRequest(string $requestId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofShellRequest($requestId));
- forShellRequestUpTo(string $requestId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));

## RuleProposalRevisionResolver (app/Resolvers/Shell/RuleProposalRevisionResolver.php)
- replying(ShellRequest $request, int $revision) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->replying($request, $revision));

## RuleRevisionResolver (app/Resolvers/Shell/RuleRevisionResolver.php)
- nextRevisionFor(Project $project, ShellRule $rule) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextRevisionFor($query, $project, $rule)); read: return (int) $query->inProject($project->id)->ofRule($rule->scope, $rule->id)->max('revision') + 1;
- forProposalRevision(string $revisionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRuleProposalRevision($revisionId));
- numberedForRule(ClassificationRule $rule, int $revision) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inProject($rule->project_id)->ofRule($rule->scope, $rule->rule_id)->withRevision($revision));

## ShellCommandClassificationResolver (app/Resolvers/Shell/ShellCommandClassificationResolver.php)
- forProgram(string $program) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProgram($program));
- classifiedAmong(array $programs) [scope]
    return new self(static fn(JournalBuilder $query) => self::readClassifiedAmong($query, $programs)); read: if ($programs === []) { return []; } $classified = $query->ofPrograms($programs)->limit(count($programs))->pluck('program'); return array_values($classified->all());

## ShellReceiptResolver (app/Resolvers/Shell/ShellReceiptResolver.php)
- pastRetention(CarbonImmutable $now, int $batch) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->pastRetention($now)->oldestFirst()->limit($batch));
- readableKeysFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readReadableKeysFor($query, $ids)); read: if ($ids === []) { return []; } return $query->whereKey($ids)->pluck('request_key', 'id')->all();
- hasCommandBySince(string $command, string $authorId, CarbonImmutable $since) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasCommandBySince($query, $command, $authorId, $since)); read: return $query->withoutGlobalScope('caller')->ofCommandBy($command, $authorId)->createdSince($since)->exists();
- forCallerRequest(ReceiptCaller $caller, string $command, string $requestKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForCallerRequest($query, $caller, $command, $requestKey)); read: $query = $query->withoutGlobalScope('caller'); $caller->limit($query); return $query->ofRequest($command, $requestKey)->first();
- lockedFor(ReceiptCaller $caller, string $command, string $requestKey) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedFor($query, $caller, $command, $requestKey)); read: $query = $query->withoutGlobalScope('caller'); $caller->limit($query); return $query->ofRequest($command, $requestKey)->locked()->first();
- withRequestKey(string $requestKey) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withRequestKey($requestKey));
- currentWithRequestKey(string $requestKey) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withContractMajor(ShellReceipt::CONTRACT_MAJOR)->withRequestKey($requestKey)->newestCreatedFirst());

## ShellRequestResolver (app/Resolvers/Shell/ShellRequestResolver.php)
- withIdAndProject(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->with('project')->whereKey($id));
- openForOperation(string $operation) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withOperation($operation)->stillOpen()->newestFirst());
- openFor(ActorReference $actor, string $operation, string $bindingDigest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->byActor($actor)->forOperation($operation, $bindingDigest)->stillOpen());

## DisabledSkillResolver (app/Resolvers/Skills/DisabledSkillResolver.php)
- of(SkillKey $key) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSkill($key->key));
- keys() [scope]
    return new self(static fn(JournalBuilder $query) => self::readKeys($query)); read: return array_values($query->limit(1000)->pluck('skill_key')->all());

## ProfileSkillAvailabilityResolver (app/Resolvers/Skills/ProfileSkillAvailabilityResolver.php)
- forProfile(ProfileKey $key) [value]
    return self::construct(key: $key);

## ProfileSkillResolver (app/Resolvers/Skills/ProfileSkillResolver.php)
- of(Profile $profile, SkillKey $key) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofProfile($profile->id)->ofSkill($key->key));
- accessesFor(string $profileId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAccessesFor($query, $profileId)); read: return $query->ofProfile($profileId)->bySkillKey()->limit(1000)->get()->mapWithKeys(fn(ProfileSkill $record) => [$record->skill_key => $record->access])->all();
- accessesTo(SkillKey $key) [scope]
    return new self(static fn(JournalBuilder $query) => self::readAccessesTo($query, $key)); read: return $query->ofSkill($key->key)->limit(1000)->get()->mapWithKeys(fn(ProfileSkill $record) => [$record->profile_id => $record->access])->all();
- noAccessCounts() [scope]
    return new self(static fn(JournalBuilder $query) => self::readNoAccessCounts($query)); read: return $query->refused()->limit(10000)->get()->countBy(fn(ProfileSkill $record) => $record->skill_key)->all();

## SkillGenerationResolver (app/Resolvers/Skills/SkillGenerationResolver.php)
- latest() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->newestFirst());

## SkillReadEntryResolver (app/Resolvers/Skills/SkillReadEntryResolver.php)
- isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsOwnedByRecipient($query, $entry, $recipient)); read: if ($entry->type !== SkillReadEntry::linkType()) { return false; } return $query->whereKey($entry->id)->ofAgent($recipient->actorId())->exists();

## SkillRecipientResolver (app/Resolvers/Skills/SkillRecipientResolver.php)
- forSession(AgentSession $session) [value]
    return self::construct(session: $session);

## SkillRefreshRequestResolver (app/Resolvers/Skills/SkillRefreshRequestResolver.php)
- hasPending() [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasPending($query)); read: return $query->pending()->exists();

## SkillRequestResolver (app/Resolvers/Skills/SkillRequestResolver.php)
- forActorRequest(ActorReference $actor, string $requestId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->byActor($actor)->ofRequest($requestId));

## SkillResolver (app/Resolvers/Skills/SkillResolver.php)
- activeIn(string $environment, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->visibleIn($environment)->unretired()->inKeyOrder()->limit($limit));
- isKeyTaken(SkillKey $key) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsKeyTaken($query, $key)); read: return $query->withKey($key)->exists();
- lockedVisible(string $skillId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedVisible($query, $skillId)); read: return $query->locked()->visibleIn(SkillRecipient::ENVIRONMENT)->whereKey($skillId)->firstOrFail();
- numbered(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->numberedInJournal($number));

## SkillRevisionResolver (app/Resolvers/Skills/SkillRevisionResolver.php)
- historyFor(Skill $skill, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSkill($skill)->newestRevisionFirst()->limit($limit));
- currentForEach(array $skills) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCurrentForEach($query, $skills)); read: $revisionIds = array_map(fn(Skill $skill) => $skill->current_revision_id, $skills); $currentIds = array_filter($revisionIds); $ids = array_values($currentIds); if ($ids === []) { return []; } return $query->whereKey($ids)->get()->keyBy('skill_id')->all();
- numbered(Skill $skill, int $revision) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNumbered($query, $skill, $revision)); read: return $query->ofSkill($skill)->atRevision($revision)->firstOrFail();
- nextNumberFor(Skill $skill) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextNumberFor($query, $skill)); read: return (int) $query->ofSkill($skill)->max('revision') + 1;

## ActivityMarkResolver (domain/Chat/src/Resolvers/ActivityMarkResolver.php)
- forChangedSource(MarkChange $change) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inChat($change->chatId())->forSource($change->source));

## ChatMessageResolver (domain/Chat/src/Resolvers/ChatMessageResolver.php)
- forSource(AuthoredModel $source) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forSource($source));
- forSourceKey(string $sourceType, string $sourceId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forSourceKey($sourceType, $sourceId));
- forMessage(string $messageId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forSourceKey(Message::linkType(), $messageId));
- forQuestion(string $questionId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->forSourceKey(QuestionNotificationKeys::target(), $questionId));
- newestInInbox(string $inboxId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->newestInInbox($inboxId));
- isInInbox(string $inboxId, string $entryId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsInInbox($query, $inboxId, $entryId)); read: return $query->ofInbox($inboxId)->whereKey($entryId)->exists();
- inInboxWithId(string $inboxId, string $entryId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofInbox($inboxId)->whereKey($entryId));
- inInboxWithIdAndSource(string $inboxId, string $entryId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofInbox($inboxId)->withSource()->whereKey($entryId));
- pageAfterWithSource(ChatMessage $cursor, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->pageAfter($cursor)->withSource()->limit($limit));
- pageBeforeWithSource(string $inboxId, ChatMessage|null $cursor, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->pageBefore($inboxId, $cursor)->withSource()->limit($limit));
- entriesOrMessagesIn(string $inboxId, array $entryIds, array $messageIds) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofInbox($inboxId)->entriesOrMessages($entryIds, $messageIds)->withSource()->limit(count($entryIds) + count($messageIds)));
- newestQuestionSourceIds(array $inboxIds, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNewestQuestionSourceIds($query, $inboxIds, $limit)); read: $questions = $query->ofInboxes($inboxIds)->ofType(ChatMessageType::Question)->newestCreatedFirst(); $newest = $questions->limit($limit); return self::idsOf($newest->pluck('source_id')->all());

## DockEntryResolver (domain/Chat/src/Resolvers/DockEntryResolver.php)
- inInboxForSource(Inbox $inbox, DockIdentity $source) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inbox)->ofSource($source));
- inInboxWithIdForSource(Inbox $inbox, string $entryId, DockIdentity $source) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inbox)->ofSource($source)->whereKey($entryId));
- isSourceDocked(DockIdentity $source) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsSourceDocked($query, $source)); read: return $query->ofSource($source)->exists();
- inboxIdsDocking(DockIdentity $source, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readInboxIdsDocking($query, $source, $limit)); read: $inboxIds = $query->ofSource($source)->limit($limit)->pluck('inbox_id')->all(); return self::idsOf($inboxIds);
- forSource(DockIdentity $source) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofSource($source));
- inInboxByAssignedAt(Inbox $inbox, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inbox)->byAssignedAt()->limit($limit));
- inInboxOlderThan(Inbox $inbox, string|null $assignedAt, string|null $entryId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->inInbox($inbox)->olderThan($assignedAt, $entryId)->newestAssignedFirst()->limit($limit));

## MessagePinResolver (domain/Chat/src/Resolvers/MessagePinResolver.php)
- ownedForMessage(ActorReference $owner, string $inboxId, string $messageId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->ofMessage($inboxId, $messageId));
- newestOwned(ActorReference $owner, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->newestPinnedFirst()->limit($limit));

## CommentResolver (domain/Comments/src/Resolvers/CommentResolver.php)
- submittedAs(ActorReference $actor, string $submissionKey) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->submittedAs($actor, $submissionKey));
- onTarget(string $type, string $id, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->onTarget($type, $id)->withAnchor()->limit($limit));
- onTargetAfter(string $type, string $id, string $afterId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->onTarget($type, $id)->withAnchor()->where('id', '>', $afterId)->limit($limit));
- onTargetWithId(string $type, string $id, string $commentId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->onTarget($type, $id)->withAnchor()->whereKey($commentId));
- publicExcerpts(string $type, string $id, int $characters, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->publiclyOrderedOn($type, $id)->excerpts($characters)->limit($limit));
- publicExcerptsAfter(string $type, string $id, CarbonImmutable $writtenAt, string $afterId, int $characters, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->publiclyOrderedOn($type, $id)->writtenAfter($writtenAt, $afterId)->excerpts($characters)->limit($limit));
- amongWithTargets(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->select(['id', 'target_type', 'target_id']));
- amongWithAnchors(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->withAnchor());

## DocumentCloseResolver (domain/Documents/src/Resolvers/DocumentCloseResolver.php)
- lastClosedFirstFor(string $documentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDocument($documentId)->lastClosedFirst());
- withToken(string $documentId, string $token) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));

## DocumentDraftResolver (domain/Documents/src/Resolvers/DocumentDraftResolver.php)
- forDocument(string $documentId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDocument($documentId));
- withToken(string $documentId, string $token) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
- heldBy(ActorReference $author) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->withDocument()->withAuthorType($author->type)->ofAuthor($author->id));
- isBeingEdited(string $documentId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsBeingEdited($query, $documentId)); read: return $query->ofDocument($documentId)->exists();

## DocumentResolver (domain/Documents/src/Resolvers/DocumentResolver.php)
- published(int|string $reference) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPublished($query, $reference)); read: $documents = $query->sharedPublished()->withCurrentRevision(); if (is_int($reference)) { return $documents->where('number', $reference)->firstOr(DocumentMissing::throwing()->numbered($reference)); } return $documents->whereKey($reference)->firstOr(DocumentMissing::throwing()->identified($reference)…
- numberFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNumberFor($query, $id)); read: return $query->whereKey($id)->firstOr(DocumentMissing::throwing()->identified($id))->number;
- lockedForEditing(int|string $number) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForEditing($query, $number)); read: $query = $query->locked()->with('currentRevision'); if (is_int($number)) { return $query->numberedInJournal($number)->firstOr(DocumentMissing::throwing()->numbered($number)); } return $query->whereKey($number)->firstOr(DocumentMissing::throwing()->identified($number));
- isSharedPublished(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsSharedPublished($query, $id)); read: return $query->sharedPublished()->whereKey($id)->exists();
- sharedWithIdAndCurrentRevision(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->withCurrentRevision()->whereKey($id));
- sharedAmongWithCurrentRevision(array $ids) [scope] [SAME AS oneById/optionalById] [SAME QUERY AS sharedWithIdAndCurrentRevision]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->withCurrentRevision()->whereKey($ids));
- amongWithRevisionCards(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
- amongWithCurrentRevision(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
- publishedNumberedWithDraft(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->withDraft()->withNumber($number));

## DocumentRevisionResolver (domain/Documents/src/Resolvers/DocumentRevisionResolver.php)
- bodyBytesFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBodyBytesFor($query, $id)); read: return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
- bodyFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBodyFor($query, $id)); read: return (string) $query->whereKey($id)->value('body');

## RecordSettlementResolver (domain/Documents/src/Resolvers/RecordSettlementResolver.php)
- onRecord(string $type, string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->onRecord($type, $id));

## ReportResolver (domain/Documents/src/Resolvers/ReportResolver.php)
- published(int|string $reference) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPublished($query, $reference)); read: $reports = $query->sharedPublished(); if (is_int($reference)) { return $reports->where('number', $reference)->firstOr(ReportMissing::throwing()->numbered($reference)); } return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
- lockedForClosing(int|string $reference) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForClosing($query, $reference)); read: $reports = $query->locked(); if (is_int($reference)) { return $reports->numberedInJournal($reference)->firstOr(ReportMissing::throwing()->numbered($reference)); } return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
- bodyBytesFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBodyBytesFor($query, $id)); read: return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
- sharedPublishedWithId(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->whereKey($id));
- isSharedPublished(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsSharedPublished($query, $id)); read: return $query->sharedPublished()->whereKey($id)->exists();
- sharedPublishedAmong(array $ids) [scope] [SAME AS oneById/optionalById] [SAME QUERY AS sharedPublishedWithId]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->whereKey($ids));
- sharedPublishedAmongWithColumns(array $ids, array $columns) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->whereKey($ids)->select($columns));
- sharedPublishedNumbered(array $numbers) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->sharedPublished()->withAnyNumber($numbers));
- bodyFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBodyFor($query, $id)); read: return (string) $query->whereKey($id)->value('body');
- countOpen() [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountOpen($query)); read: return $query->sharedPublished()->inAttention(AttentionStatus::Active)->count();

## RetainedDraftResolver (domain/Documents/src/Resolvers/RetainedDraftResolver.php)
- recoverableWithId(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->forRecovery()->whereKey($id));

## TextUploadChunkResolver (domain/Documents/src/Resolvers/TextUploadChunkResolver.php)
- bodyFor(TextUpload $upload) [scope]
    return new self(static fn(JournalBuilder $query) => self::readBodyFor($query, $upload)); read: return self::joinedChunks($query, $upload);
- storedTextAt(string $uploadId, int $position) [scope]
    return new self(static fn(JournalBuilder $query) => self::readStoredTextAt($query, $uploadId, $position)); read: return $query->ofUpload($uploadId)->atPosition($position)->option()->map(self::textOf(...));

## TextUploadResolver (domain/Documents/src/Resolvers/TextUploadResolver.php)
- unexpiredWithId(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unexpired()->whereKey($id))->refusing(UploadExpired::forUpload());
- sealedWithId(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unexpired()->alreadySealed()->whereKey($id))->refusing(UploadExpired::forUpload());
- sealedFor(SessionProvenance $sessions, string $sessionId, string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readSealedFor($query, $sessions, $sessionId, $id)); read: $uploads = $query->withoutGlobalScope(TextUpload::SESSION_SCOPE); return $sessions->fromSession($uploads, $sessionId)->unexpired()->alreadySealed()->findOr($id, UploadExpired::throwing()->forUpload());
- countActive() [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountActive($query)); read: return $query->unexpired()->unconsumed()->count();

## GithubHandoverResolver (domain/Integrations/src/Resolvers/GithubHandoverResolver.php)
- waitingOn(string $codeDigest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
- isWaitingFor(string $codeDigest) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsWaitingFor($query, $codeDigest)); read: return $query->acrossActors()->waitingOn($codeDigest)->exists();

## GithubImportResolver (domain/Integrations/src/Resolvers/GithubImportResolver.php)
- latestFor(ActorReference $owner) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->newestFirst());
- latestForRepository(ActorReference $owner, string $repositoryId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->ofRepository($repositoryId)->newestFirst()->locked());
- forAnyoneWithId(string $importId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->whereKey($importId)->locked());
- cloningByDigest(string $credentialDigest) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->cloningWith($credentialDigest));
- reservedExports(ActorReference $owner, array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readReservedExports($query, $owner, $ids)); read: $exports = $query->ownedBy($owner)->pendingExports($ids)->pluck('export_id')->all(); $unique = array_unique($exports); return array_values($unique);
- lockedFor(ActorReference $owner, string $importId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedFor($query, $owner, $importId)); read: return $query->ownedBy($owner)->whereKey($importId)->locked()->firstOrFail();

## IntegrationAccountResolver (domain/Integrations/src/Resolvers/IntegrationAccountResolver.php)
- githubFor(ActorReference $owner) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));

## MemoryResolver (domain/Memory/src/Resolvers/MemoryResolver.php)
- owned() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query);
- textsFor(ActorReference $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTextsFor($query, $owner)); read: return array_values($query->ownedBy($owner)->byWeightDescendingThenId()->pluck('text')->all());
- hasAnyFor(ActorReference $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasAnyFor($query, $owner)); read: return $query->ownedBy($owner)->exists();
- ownedPage(ActorReference $owner, int $page, int $size) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->orderByDesc('weight')->orderBy('id')->forPage($page, $size));
- countOwned(ActorReference $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountOwned($query, $owner)); read: return $query->ownedBy($owner)->count();
- ownedWithId(ActorReference $owner, string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ownedBy($owner)->whereKey($id));

## PhaseCheckResolver (domain/Plans/src/Resolvers/PhaseCheckResolver.php)
- forReceipt(Phase $phase, string $receiptId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPhase($phase)->ofReceipt($receiptId));

## PhaseResolver (domain/Plans/src/Resolvers/PhaseResolver.php)
- numberedInPlanId(string $planId, int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->numbered($number))->refusing(RecordUnavailable::numbered('phase', $number));
- currentNumbersFor(array $planIds) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCurrentNumbersFor($query, $planIds)); read: return $query->ofPlans($planIds)->selectRaw('plan_id, coalesce(min(case when finished_tasks < total_tasks then number end), max(number)) as current')->perPlan()->pluck('current', 'plan_id')->map(fn(mixed $number) => (int) $number)->all();
- headingsIn(string $planId, int $after, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHeadingsIn($query, $planId, $after, $limit)); read: return $query->ofPlan($planId)->numberedAfter($after)->inNumberOrder()->limit($limit)->get();
- holdingTask(string $taskId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->holdingTask($taskId)->withPlan());
- forPlanByNumber(string $planId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->byNumber());
- keyShared(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
- existingIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readExistingIdsAmong($query, $ids)); read: $foundIds = $query->whereKey($ids)->pluck('id')->all(); return self::idsOf($foundIds);
- forPlans(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlans($ids)->select(['plan_id', 'number', 'title']));

## PhaseTaskResolver (domain/Plans/src/Resolvers/PhaseTaskResolver.php)
- phaseNumbersInPlan(string $planId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPhaseNumbersInPlan($query, $planId)); read: $numbers = $query->inPlanOrder($planId)->pluck('phases.number', 'phase_tasks.task_id')->all(); return array_map(intval(...), $numbers);
- taskIdsByPhase(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTaskIdsByPhase($query, $ids)); read: $taskIds = array_fill_keys($phaseIds, []); $phaseTasks = $query->ofPhases($phaseIds)->inPositionOrder()->get(['phase_id', 'task_id']); foreach ($phaseTasks as $phaseTask) { $taskIds[$phaseTask->phase_id][] = (string) $phaseTask->task_id; } return $taskIds;
- pageFor(string $phaseId, int $afterPosition, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPageFor($query, $phaseId, $afterPosition, $limit)); read: return $query->ofPhase($phaseId)->placedAfter($afterPosition)->inPositionOrder()->limit($limit)->pluck('task_id', 'position')->map(fn(mixed $taskId) => (string) $taskId)->all();
- countInPhase(string $phaseId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountInPhase($query, $phaseId)); read: return $query->ofPhase($phaseId)->count();
- forTasks(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTasks($ids));
- taskIdsForPhases(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTaskIdsForPhases($query, $ids)); read: $taskIds = $query->ofPhases($phaseIds)->byPhaseIdThenPosition()->pluck('task_id')->all(); return array_map(strval(...), array_values($taskIds));
- taskIdsForPlan(string $planId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTaskIdsForPlan($query, $planId)); read: $taskIds = $query->inPlanOrder($planId)->pluck('phase_tasks.task_id')->all(); return self::idsOf($taskIds);
- taskIdsForPhase(string $phaseId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readTaskIdsForPhase($query, $phaseId)); read: $taskIds = $query->ofPhase($phaseId)->inPositionOrder()->pluck('task_id')->all(); return self::idsOf($taskIds);
- forPhasesByPosition(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPhases($ids)->byPosition());

## PlanResolver (domain/Plans/src/Resolvers/PlanResolver.php)
- lockedForChange(string $planId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForChange($query, $planId)); read: $plan = $query->locked()->findOrFail($planId); $plan->assertNotUnderReview(); return $plan;
- numbered(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->numberedInJournal($number));
- existsWithId(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readExistsWithId($query, $id)); read: return $query->whereKey($id)->exists();
- startedAmong(array $ids) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->amongIds($ids)->inStates([PlanStatus::Started])->oldestFirst());
- listedPage(string|null $search, array $states, Option $focused, int $page, int $size) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->matching($search)->inStates($states)->listOrder($focused)->forPage($page, $size));
- countListed(string|null $search, array $states) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountListed($query, $search, $states)); read: return $query->matching($search)->inStates($states)->count();
- heldPage(array $ids, string|null $search, array $states, Option $focused, int $page, int $size) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->amongIds($ids)->matching($search)->inStates($states)->listOrder($focused)->forPage($page, $size));
- countHeld(array $ids, string|null $search, array $states) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountHeld($query, $ids, $search, $states)); read: return $query->amongIds($ids)->matching($search)->inStates($states)->count();
- isListed(string $id, string|null $search) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsListed($query, $id, $search)); read: return $query->matching($search)->whereKey($id)->exists();
- keyShared(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
- existingIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readExistingIdsAmong($query, $ids)); read: $foundIds = $query->whereKey($ids)->pluck('id')->all(); return self::idsOf($foundIds);
- amongWithColumns(array $ids, array $columns) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($ids)->select($columns));

## PlanReviewEditionResolver (domain/Plans/src/Resolvers/PlanReviewEditionResolver.php)
- requestedFor(string $planId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Requested)->newestNumberFirst());
- numberedIn(string $planId, int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->numbered($number));
- latestFor(string $planId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->newestNumberFirst());
- latestApprovalFor(string $planId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Approved)->newestNumberFirst());
- currentApprovalFor(string $planId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Approved)->current()->newestNumberFirst());
- nextNumberFor(Plan $plan) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextNumberFor($query, $plan)); read: return (int) $query->ofPlan($plan->id)->max('number') + 1;

## ProblemChangeResolver (domain/Problems/src/Resolvers/ProblemChangeResolver.php)
- nextSequence() [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextSequence($query)); read: return (int) $query->max('sequence') + 1;
- latestSequence() [scope]
    return new self(static fn(JournalBuilder $query) => self::readLatestSequence($query)); read: return (int) $query->max('sequence');
- afterSequence(int $sequence, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->afterSequence($sequence)->limit($limit));
- oldestSequence() [scope]
    return new self(static fn(JournalBuilder $query) => self::readOldestSequence($query)); read: return (int) $query->min('sequence');

## ProblemIgnoreResolver (domain/Problems/src/Resolvers/ProblemIgnoreResolver.php)
- forOwnerForProblem(ActorReference $owner, Problem $problem) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->byActor($owner)->forProblem($problem));
- isIgnoredBy(Problem $problem, ActorReference $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsIgnoredBy($query, $problem, $owner)); read: return $query->byActor($owner)->forProblem($problem)->forDigest($problem->fingerprint)->exists();

## ProblemResolver (domain/Problems/src/Resolvers/ProblemResolver.php)
- active(ProblemSubject $subject) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->activeFor($subject));
- isHandoffMessage(ActorReference $reader, string $messageId) [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsHandoffMessage($query, $reader, $messageId)); read: return $query->handedTo($reader)->withMessage($messageId)->exists();
- countClosedAs(ProblemStatus $status) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountClosedAs($query, $status)); read: return $query->closedAs($status)->count();
- countHiddenFrom(ActorReference $owner) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountHiddenFrom($query, $owner)); read: return $query->active()->hiddenFrom($owner)->count();
- activeKeysAmong(array $keys) [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveKeysAmong($query, $keys)); read: $activeKeys = $query->active()->ofActiveKeys($keys)->pluck('active_key')->all(); return self::idsOf($activeKeys);

## QuestionAnswerNoticeResolver (domain/Questions/src/Resolvers/QuestionAnswerNoticeResolver.php)
- forQuestion(Question $question) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofQuestion($question->id));
- undeliveredFor(ActorReference $recipient, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->undeliveredFor($recipient)->limit($limit));

## QuestionResolver (domain/Questions/src/Resolvers/QuestionResolver.php)
- lockedById(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedById($query, $id)); read: return $query->locked()->whereKey($id)->firstOrFail();
- unansweredNewestFirst(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->unansweredNewestFirst()->limit($limit));

## ReporterRunResolver (domain/Reporting/src/Resolvers/ReporterRunResolver.php)
- runningFor(ActorReference $reporter) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofReporter($reporter)->running());
- newestFiled() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->filed()->newestWindowFirst());
- hasStartedSince(CarbonImmutable $moment) [scope]
    return new self(static fn(JournalBuilder $query) => self::readHasStartedSince($query, $moment)); read: return $query->startedSince($moment)->exists();
- nextWindowStart(CarbonImmutable $firstStart) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextWindowStart($query, $firstStart)); read: $newest = $query->newestWindowFirst()->first(); if ($newest === null) { return $firstStart; } return $newest->window_until;

## RuleResolver (domain/Rules/src/Resolvers/RuleResolver.php)
- ownerKeyFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readOwnerKeyFor($query, $id)); read: $record = $query->findOrFail($id); return $record->projectOwner()->key();
- activeOldestFirst() [scope]
    return new self(static fn(JournalBuilder $query) => self::readActiveOldestFirst($query)); read: return array_values($query->active()->oldestFirst()->get(['id', 'number', 'text'])->all());
- numbered(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->numberedInJournal($number));
- newestFirst() [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->newestFirst());
- listedPage(string $search, array $statuses, int $page, int $size) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->matching($search)->inStatuses($statuses)->orderByDesc('id')->forPage($page, $size));
- countListed(string $search, array $statuses) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountListed($query, $search, $statuses)); read: return $query->matching($search)->inStatuses($statuses)->count();
- isAnyAwaitingReview() [scope]
    return new self(static fn(JournalBuilder $query) => self::readIsAnyAwaitingReview($query)); read: return $query->awaitingReview()->exists();
- countActive() [scope]
    return new self(static fn(JournalBuilder $query) => self::readCountActive($query)); read: return $query->active()->count();

## FollowerRunQueryResolver (domain/Sequences/src/Resolvers/FollowerRunQueryResolver.php)
- of(ActorReference $follower) [value]
    return self::construct(follower: $follower);

## SequenceFollowerResolver (domain/Sequences/src/Resolvers/SequenceFollowerResolver.php)
- all() [value]
    return self::construct();

## SequenceRunResolver (domain/Sequences/src/Resolvers/SequenceRunResolver.php)
- numbered(int $number) [scope]
    return self::makeRecord(static fn(JournalBuilder $query) => $query->forActor()->numberedInJournal($number)->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
- followedBy(ActorReference $follower, string $runId) [scope]
    return self::makeRecord(static fn(JournalBuilder $query) => $query->ownedBy($follower)->findOr($runId, SequenceRunMissing::throwing()->forId($runId)));
- lockedById(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedById($query, $id)); read: $unassigned = $query->clone()->locked()->withoutGlobalScope(ActorScope::class)->whereNull('actor_id')->whereKey($id); $missing = SequenceRunMissing::throwing()->forId($id); return $query->clone()->locked()->forActor()->whereKey($id)->firstOr(static fn() => $unassigned->firstOr($missing));
- forAnyoneWithId(string $id) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->whereKey($id));
- forAnyoneAmong(array $ids) [scope] [SAME AS oneById/optionalById] [SAME QUERY AS forAnyoneWithId]
    return self::withScope(static fn(JournalBuilder $query) => $query->acrossActors()->whereKey($ids));

## TaskCheckResolver (domain/Tasks/src/Resolvers/TaskCheckResolver.php)
- pageFor(string $taskId, string|null $afterId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTask($taskId)->olderThan($afterId)->newestFirst()->limit($limit));
- forProcessRun(string $runId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRun($runId));

## TaskHistoryEntryResolver (domain/Tasks/src/Resolvers/TaskHistoryEntryResolver.php)
- pageFor(string $taskId, int|null $beforeSequence, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTask($taskId)->before($beforeSequence)->newestSequenceFirst()->newestFirst()->limit($limit));

## TaskLogEntryResolver (domain/Tasks/src/Resolvers/TaskLogEntryResolver.php)
- pageAfter(string $taskId, int $sequence, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTask($taskId)->after($sequence)->inSequenceOrder()->oldestFirst()->limit($limit));
- pageBefore(string $taskId, int|null $sequence, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTask($taskId)->before($sequence)->newestSequenceFirst()->newestFirst()->limit($limit));
- nextSequenceFor(Task $task) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNextSequenceFor($query, $task)); read: return (int) $query->ofTask($task->id)->max('sequence') + 1;
- forTaskWithId(string $taskId, string $entryId) [scope] [SAME AS oneById/optionalById]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofTask($taskId)->whereKey($entryId));

## TaskResolver (domain/Tasks/src/Resolvers/TaskResolver.php)
- forId(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id))->refusing(TaskMissing::forId($id));
- madeByDuring(ActorReference $creator, CarbonImmutable $from, CarbonImmutable $until, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readMadeByDuring($query, $creator, $from, $until, $limit)); read: $tasks = $query->madeBy($creator)->createdBetween($from, $until)->oldestMadeFirst()->limit($limit)->get(); return array_values($tasks->all());
- forIds(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForIds($query, $ids)); read: if ($ids === []) { return []; } $distinct = array_unique($ids); $unique = array_values($distinct); // Whole rows, as each one is read through its Resource. return $query->whereKey($unique)->get()->keyBy('id')->all();
- numberFor(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readNumberFor($query, $id)); read: return (int) $query->whereKey($id)->value('number');
- numbered(int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->numberedInJournal($number));
- finishedCountSince(CarbonImmutable $since) [scope]
    return new self(static fn(JournalBuilder $query) => self::readFinishedCountSince($query, $since)); read: return $query->finishedSince($since)->count();
- blockedLongestFirst(int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->blockedLongestFirst()->limit($limit));
- projectIdsFor(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readProjectIdsFor($query, $ids)); read: return $query->whereKey($ids)->pluck('project_id', 'id')->all();
- listed(string|null $search, array $states) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->matching($search)->inStates($states)->orderBy('id'));
- listedAmong(QueryBuilder $ids, string|null $search, array $states) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->amongSelectedIds($ids)->matching($search)->inStates($states)->orderBy('id'));
- listedOutside(QueryBuilder $ids, string|null $search, array $states) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->outsideSelectedIds($ids)->matching($search)->inStates($states)->orderBy('id'));
- listedHeld(array $ids, string|null $search, array $states) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->amongIds($ids)->matching($search)->inStates($states)->orderBy('id'));
- keyShared(string $id) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
- statusesById(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readStatusesById($query, $ids)); read: return $query->whereKey($ids)->oldestFirst()->pluck('status', 'id')->all();
- existingIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readExistingIdsAmong($query, $ids)); read: return array_values(array_map(strval(...), $query->whereKey($ids)->pluck('id')->all()));

## TaskRunResolver (domain/Tasks/src/Resolvers/TaskRunResolver.php)
- numberedFor(Task $task, int $number) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofRun($task->id, $number))->refusing(TaskRunMissing::forRun($task->number, $number));
- forPairs(array $pairs) [scope]
    return new self(static fn(JournalBuilder $query) => self::readForPairs($query, $pairs)); read: if ($pairs === []) { return new \Illuminate\Database\Eloquent\Collection(); } return $query->ofAnyPair($pairs)->limit(count($pairs))->get();
- currentFor(Task $task) [scope]
    return new self(static fn(JournalBuilder $query) => self::readCurrentFor($query, $task)); read: return self::latestRunOf($query, $task);

## TaskStartWaitResolver (domain/Tasks/src/Resolvers/TaskStartWaitResolver.php)
- lockedForReview(string $id) [scope]
    return new self(static fn(JournalBuilder $query) => self::readLockedForReview($query, $id)); read: return $query->locked()->acrossActors()->whereKey($id)->firstOr(ModelMissing::throwing()->for(TaskStartWait::class, $id));
- openFor(string $taskId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->openFor($taskId));

## TaskWaitResolver (domain/Tasks/src/Resolvers/TaskWaitResolver.php)
- forDependent(string $dependentId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDependents([$dependentId])->oldestFirst()->limit($limit));
- onPrerequisite(string $prerequisiteId, int $limit) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->onPrerequisite($prerequisiteId)->oldestFirst()->limit($limit));
- forDependents(array $dependentIds) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDependents($dependentIds));
- between(string $dependentId, string $prerequisiteId) [scope]
    return self::withScope(static fn(JournalBuilder $query) => $query->ofDependents([$dependentId])->onPrerequisite($prerequisiteId));
- prerequisiteIdsFor(array $dependentIds, int $limit) [scope]
    return new self(static fn(JournalBuilder $query) => self::readPrerequisiteIdsFor($query, $dependentIds, $limit)); read: $ids = $query->ofDependents($dependentIds)->onePerPrerequisite()->limit($limit)->pluck('prerequisite_task_id'); $prerequisiteIds = array_map(strval(...), $ids->all()); return array_values($prerequisiteIds);
- dependentIdsAmong(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readDependentIdsAmong($query, $ids)); read: $waiting = $query->ofDependents($ids)->onePerDependent()->pluck('dependent_task_id'); $dependentIds = array_map(strval(...), $waiting->all()); return array_values($dependentIds);
- within(array $ids) [scope]
    return new self(static fn(JournalBuilder $query) => self::readWithin($query, $ids)); read: if ($ids === []) { return []; } $among = array_flip($ids); $waits = $query->ofDependents($ids)->get(); $within = array_filter($waits->all(), fn(TaskWait $wait) => isset($among[$wait->prerequisite_task_id])); return array_values($within);
