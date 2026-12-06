<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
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
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\RecordResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use PhpOption\Option;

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

    /**
     * @param  AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>  $sessionResolver
     * @param  SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>  $latestGenerationResolver
     * @param  SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>  $handedGenerationResolver
     * @param  SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>  $lastReadsResolver
     */
    private function __construct(
        #[Resolver(factory: AgentSessionResolver::oneVisible(...))]
        private readonly AgentSessionResolver&RecordResolver $sessionResolver,
        #[Resolver(factory: SkillGenerationResolver::latestReady(...))]
        private readonly SkillGenerationResolver&OptionResolver $latestGenerationResolver,
        #[Resolver(factory: SkillGenerationResolver::handedTo(...))]
        private readonly SkillGenerationResolver&OptionResolver $handedGenerationResolver,
        #[Resolver(factory: [AgentSessionResolver::oneVisible(...), SkillRecipientResolver::class])]
        private readonly SkillRecipientResolver $recipientResolver,
        #[Resolver(factory: self::lastReadsResolverOf(...))]
        private readonly SkillReadEntryResolver&CollectionResolver $lastReadsResolver,
        private readonly SkillRepository $skills,
        private readonly SkillSelection $selection,
        private readonly StackInspectionQuery $stacks,
    ) {}

    public static function forSession(string $sessionId): self
    {
        return self::construct(sessionId: $sessionId);
    }

    /**
     * @return list<SessionSkillStatus>
     */
    protected function resolveValue(): array
    {
        $session = $this->sessionResolver->resolve();
        $entries = $this->skills->all();
        $selected = $this->selectionOf($session, $entries);
        $handed = $this->handedGenerationResolver->resolve();
        $latest = $this->latestGenerationResolver->resolve();
        $lastReads = $this->lastReadsResolver->resolve()->reverse()->keyBy('skill_key')->all();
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
            $selected = $this->selection->select($entries, $this->recipientResolver->resolve());
        } catch (SkillRecipientUnavailable $refused) {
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
     * The session's newest reads, newest first.
     *
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    private static function lastReadsResolverOf(string $sessionId): SkillReadEntryResolver&CollectionResolver
    {
        return SkillReadEntryResolver::newestOfSession($sessionId, self::MOST_READS);
    }
}
