<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\HandSessionSkills;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Skills\SkillGenerationResolver;
use App\Deprecated\Resolvers\Skills\SkillRecipientResolver;
use App\Deprecated\Skills\Concerns\SelectsSkills;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Models\SkillGeneration;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Skills\Commands\HandSessionSkills\HandSessionSkillsCommand;

/**
 * Picks the keys the session's profile and context select from the ready generation, and hands them to the session
 * when the generation or the keys changed; a journal with no ready generation hands nothing.
 *
 * @deprecated
 */
final readonly class HandSessionSkillsHandler implements CommandHandler
{
    use SelectsSkills;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SkillGenerationResolver<Option<SkillGeneration>>  $generation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

        #[Optional]
        private SkillGenerationResolver $generation,

        // ----------[ Dependencies ]----------

        private SkillCatalogue $skills,
        private DriverService $drivers,

    ) {}

    public function handle(HandSessionSkillsCommand $command): AgentSession
    {
        $session = $this->session->byId($command->sessionId)->resolve();
        $ready = $this->generation->inState(GenerationStatus::Ready)->newestFirst()->resolve();

        if ($ready->isEmpty()) {
            return $session;
        }

        $this->handChangedSelection($session, $ready->get());

        return $session;
    }

    /**
     * Hands the session the keys the generation selects for it, when the generation or the keys changed.
     */
    private function handChangedSelection(AgentSession $session, SkillGeneration $generation): void
    {
        $keys = $this->selectedKeys($session, $generation);

        if ($this->hasSelectionChanged($session, $generation, $keys)) {
            $session->handSkills($generation, $keys, $this->mandatoryAmong($keys, $session));
        }
    }

    /**
     * The keys the session's profile and context select that the generation holds, in the catalogue's order.
     *
     * @return list<string>
     */
    private function selectedKeys(AgentSession $session, SkillGeneration $generation): array
    {
        $recipient = SkillRecipientResolver::forSession($session)->resolve();
        $selected = $this->selectedSkills($this->skills->all(), $recipient);

        $selectedKeys = array_filter(
            $selected->selectedKeys(),
            fn (string $key) => $generation->entry($key) !== null,
        );

        return array_values($selectedKeys);
    }

    /**
     * The keys among these whose skills the session's agent must read before its work; none when its driver cannot
     * report a read, as such an agent could never finish reading.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function mandatoryAmong(array $keys, AgentSession $session): array
    {
        if (! $this->drivers->get($session->driver_key)->reportsSkillReads()) {
            return [];
        }

        $mandatory = array_filter($this->skills->all(), fn (SkillEntry $skill) => $skill->isMandatory);
        $mandatoryKeys = array_map(fn (SkillEntry $skill) => $skill->key->key, $mandatory);

        return array_values(array_intersect($keys, $mandatoryKeys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function hasSelectionChanged(AgentSession $session, SkillGeneration $generation, array $keys): bool
    {
        return $session->skill_generation_id !== $generation->id || $session->skill_keys !== $keys;
    }
}
