<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SessionSkillFacts;
use App\Skills\Dtos\SessionSkillStatus;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Exceptions\SkillRecipientUnavailable;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillReadEntry;
use App\Skills\SkillSelection;
use App\States\Contracts\StackInspectionQuery;
use App\States\ReadSkillState;
use App\States\StateTypes;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every catalogue skill as one session the actor of this request may see has it, read afresh each time; another
 * session is refused.
 *
 * @extends AbstractResolver<list<SessionSkillStatus>>
 */
#[Scoped]
final class SessionSkillsResolver extends AbstractResolver
{
    private const int MOST_READS = 200;

    private function __construct(
        #[Resolver(initializer: self::sessionOf(...))]
        private readonly VisibleSkillSessionResolver $session,
        private readonly SkillRepository $skills,
        private readonly SkillSelection $selection,
        private readonly StackInspectionQuery $stacks,
    ) {}

    public static function forSession(string $sessionId): self
    {
        return self::construct(sessionId: $sessionId);
    }

    // @phpstan-ignore method.unused (the #[Resolver] initializer of the constructor calls it)
    private static function sessionOf(string $sessionId): VisibleSkillSessionResolver
    {
        return VisibleSkillSessionResolver::forSession($sessionId);
    }

    /**
     * @return list<SessionSkillStatus>
     */
    protected function resolveValue(): array
    {
        $session = $this->session->resolve();
        $entries = $this->skills->all();
        $selected = $this->selectionOf($session, $entries);
        $handed = $this->handedGeneration($session);
        $latest = SkillGenerationResolver::withScope(new ReadyGenerationScope())->optional()->resolve();
        $lastReads = $this->lastReadsOf($session);
        $waitingKeys = $this->waitingSkillsOf($session);
        $facts = new SessionSkillFacts($session, $selected, $handed, $latest, $lastReads, $waitingKeys);

        return array_map($facts->statusOf(...), $entries);
    }

    /**
     * The keys selected now, and the reason each other skill is not; a session without a context selects none.
     *
     * @param  list<SkillEntry>  $entries
     * @return array{selected: list<string>, reasons: array<string, string>}
     */
    private function selectionOf(AgentSession $session, array $entries): array
    {
        try {
            $selected = $this->selection->select($entries, SkillRecipientResolver::forSession($session)->resolve());
        } catch (SkillRecipientUnavailable $refused) {
            $keys = array_map(fn (SkillEntry $entry) => $entry->key->key, $entries);

            return ['selected' => [], 'reasons' => array_fill_keys($keys, $refused->getMessage())];
        }

        $reasons = [];

        foreach ($selected->excluded as $excluded) {
            $reasons[$excluded->key->key] = $excluded->reason;
        }

        return ['selected' => $selected->selectedKeys(), 'reasons' => $reasons];
    }

    /**
     * @return Option<SkillGeneration>
     */
    private function handedGeneration(AgentSession $session): Option
    {
        if ($session->skill_generation_id === null) {
            return None::create();
        }

        $generation = SkillGenerationResolver::oneById($session->skill_generation_id)->resolve();

        return Some::create($generation);
    }

    /**
     * The session's newest read of each skill, by key.
     *
     * @return array<string, SkillReadEntry>
     */
    private function lastReadsOf(AgentSession $session): array
    {
        $sessionId = $session->id;
        $reads = SkillReadEntryResolver::withScope(fn (JournalBuilder $query) => $this->newestReads($query, $sessionId))
            ->many()
            ->resolve();

        return $reads->reverse()->keyBy('skill_key')->all();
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
                $waiting = [...$waiting, ...$frame->textList('skillKeys')];
            }
        }

        return $waiting;
    }

    /**
     * @param  JournalBuilder<SkillReadEntry>  $query
     */
    private function newestReads(JournalBuilder $query, string $sessionId): void
    {
        $query->ofSession($sessionId)->newestFirst()->limit(self::MOST_READS);
    }
}
