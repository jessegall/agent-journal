<?php

declare(strict_types=1);

namespace App\Skills\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Resolvers\Skills\SkillGenerationResolver;
use App\Resolvers\Skills\SkillReadEntryResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\HandedSkillsReport;
use App\Skills\Data\SkillStatus;
use App\Skills\Dtos\SessionSkillStatus;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Exceptions\SkillContextUnavailable;
use App\Skills\Exceptions\SkillSessionHidden;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillReadEntry;
use App\Skills\SkillSelection;
use App\States\Contracts\StackInspectionQuery;
use App\States\ReadSkillState;
use App\States\StateTypes;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Reads what skills the acting actor's sessions were handed: a user sees every session, an agent only its own.
 */
final readonly class SessionSkillStatusReader
{
    private const int MOST_SESSIONS = 200;

    private const int MOST_READS = 200;

    public function __construct(
        private CurrentActor $actors,
        private AgentInspection $inspection,
        private SkillRepository $skills,
        private SkillContextReader $contexts,
        private SkillSelection $selection,
        private StackInspectionQuery $stacks,
    ) {}

    /**
     * Every catalogue skill as one visible session has it, evaluated afresh on each call.
     *
     * @return list<SessionSkillStatus>
     *
     * @throws SkillSessionHidden for a session the actor may not see
     */
    public function skillsOfSession(string $sessionId): array
    {
        $session = $this->visibleSession($sessionId);
        $skillEntries = $this->skills->all();
        $selection = $this->selectionOf($session, $skillEntries);

        $handedGeneration = $this->handedGeneration($session);

        $latest = SkillGenerationResolver::withScope(new ReadyGenerationScope())->optional()->resolve();
        $lastReads = $this->lastReadsOf($session);
        $waitingKeys = $this->waitingSkillsOf($session);

        return array_map(function (SkillEntry $entry) use (
            $session,
            $selection,
            $handedGeneration,
            $latest,
            $lastReads,
            $waitingKeys,
        ) {
            $key = $entry->key->key;
            $selected = in_array($key, $selection['selected'], true);
            $handedDigest = self::handedDigestOf($session, $handedGeneration, $key);

            $changed = $selected !== ($handedDigest !== null)
                || ($handedDigest !== null && $handedDigest !== $entry->rendered->digest);

            $isWaiting = in_array($key, $waitingKeys, true);

            $generatedDigest = self::digestIn($latest, $key);

            return new SessionSkillStatus(
                $key,
                $entry->revision,
                $generatedDigest,
                $selected,
                $selected ? 'selected' : $selection['reasons'][$key] ?? 'not-selected',
                $handedDigest === null ? null : $session->skill_generation_id,
                $changed,
                $lastReads[$key] ?? null,
                $isWaiting,
            );
        }, $skillEntries);
    }

    /**
     * The digest of the skill as the session was handed it; none for a skill it was not handed.
     */
    private static function handedDigestOf(
        AgentSession $session,
        SkillGeneration|null $generation,
        string $key,
    ): string|null {
        if (! $session->hasSkill($key)) {
            return null;
        }

        return $generation?->entry($key)?->digest;
    }

    /**
     * The skills the reading state of the session's stack still waits for, as its frame saves them.
     *
     * @return list<string>
     */
    private function waitingSkillsOf(AgentSession $session): array
    {
        $typeKey = StateTypes::keyOf(ReadSkillState::class);
        $waiting = [];

        foreach ($this->stacks->forTarget($session->target)->frames as $frame) {
            if ($frame->typeKey === $typeKey) {
                $waiting = [
                    ...$waiting,
                    ...$frame->textList('skillKeys'),
                ];
            }
        }

        return $waiting;
    }

    /**
     * The session's newest read of each skill, by key.
     *
     * @return array<string, SkillReadEntry>
     */
    private function lastReadsOf(AgentSession $session): array
    {
        $lastReads = [];

        $sessionId = $session->id;
        $reads = SkillReadEntryResolver::withScope(fn (JournalBuilder $query) => $this->newestReads($query, $sessionId))
            ->many()
            ->resolve();

        foreach ($reads as $read) {
            $lastReads[$read->skill_key] ??= $read;
        }

        return $lastReads;
    }

    /**
     * The keys selected now, and the reason each other skill is not; a required-skill conflict selects none.
     *
     * @param  list<SkillEntry>  $entries
     * @return array{selected: list<string>, reasons: array<string, string>}
     */
    private function selectionOf(AgentSession $session, array $entries): array
    {
        try {
            $selected = $this->selection->select($entries, $this->contexts->forSession($session));
        } catch (SkillContextUnavailable $refused) {
            $keys = array_map(fn (SkillEntry $entry) => $entry->key->key, $entries);

            return [
                'selected' => [],
                'reasons' => array_fill_keys($keys, $refused->getMessage()),
            ];
        }

        $reasons = [];

        foreach ($selected->excluded as $excluded) {
            $reasons[$excluded->key->key] = $excluded->reason;
        }

        return [
            'selected' => $selected->selectedKeys(),
            'reasons' => $reasons,
        ];
    }

    public function status(): SkillStatus
    {
        return $this->statusOf($this->visibleSessions());
    }

    /**
     * The status of one session the actor may see.
     *
     * @throws SkillSessionHidden for a session the actor may not see, naming nothing
     */
    public function statusOfSession(string $sessionId): SkillStatus
    {
        $session = $this->visibleSession($sessionId);

        return $this->statusOf(new Collection([$session]));
    }

    /**
     * @throws SkillSessionHidden for a session the actor may not see
     */
    private function visibleSession(string $sessionId): AgentSession
    {
        foreach ($this->visibleSessions() as $session) {
            if ($session->id === $sessionId) {
                return $session;
            }
        }

        throw SkillSessionHidden::create();
    }

    /**
     * @param  Collection<int, AgentSession>  $sessions
     */
    private function statusOf(Collection $sessions): SkillStatus
    {
        $latest = SkillGenerationResolver::withScope($this->newestFirst(...))->optional()->resolve();
        $report = $latest->map(fn (SkillGeneration $generation) => $generation->report)->getOrElse(null);
        $handed = $sessions->map(fn (AgentSession $session) => HandedSkillsReport::of($session))->values()->all();

        return new SkillStatus($report, $handed);
    }

    /**
     * @return Collection<int, AgentSession>
     */
    private function visibleSessions(): Collection
    {
        if ($this->inspection->seesEveryAgent()) {
            return AgentSessionResolver::withScope($this->newestSessions(...))->many()->resolve();
        }

        $agentId = $this->actors->actor()->actorId();

        return AgentSessionResolver::withScope(fn (JournalBuilder $query) => $this->newestOfAgent($query, $agentId))
            ->many()
            ->resolve();
    }

    private function handedGeneration(AgentSession $session): SkillGeneration|null
    {
        if ($session->skill_generation_id === null) {
            return null;
        }

        return SkillGenerationResolver::oneById($session->skill_generation_id)->resolve();
    }

    /**
     * @param  JournalBuilder<SkillReadEntry>  $query
     */
    private function newestReads(JournalBuilder $query, string $sessionId): void
    {
        $query->ofSession($sessionId)->newestFirst()->limit(self::MOST_READS);
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function newestSessions(JournalBuilder $query): void
    {
        $query->newestFirst()->limit(self::MOST_SESSIONS);
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function newestOfAgent(JournalBuilder $query, string $agentId): void
    {
        $query->ofAgents([$agentId])->newestFirst()->limit(self::MOST_SESSIONS);
    }

    /**
     * The digest the newest ready generation holds for a skill, or null before the first refresh.
     *
     * @param  Option<SkillGeneration>  $latest
     */
    private static function digestIn(Option $latest, string $key): string|null
    {
        if ($latest->isEmpty()) {
            return null;
        }

        return $latest->get()->entry($key)?->digest;
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    private function newestFirst(JournalBuilder $query): void
    {
        $query->newestFirst();
    }
}
