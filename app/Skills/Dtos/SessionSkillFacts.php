<?php

declare(strict_types=1);

namespace App\Skills\Dtos;

use App\Agents\Models\AgentSession;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillReadEntry;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * What one session's skill statuses are read from: the session, the selection made for it now, the generation it was
 * handed, the newest ready generation, its last reads and the skills its reading state still waits for.
 */
final class SessionSkillFacts extends Dto
{
    /**
     * @param  array{selected: list<string>, reasons: array<string, string>}  $selection
     * @param  Option<SkillGeneration>  $handedGeneration
     * @param  Option<SkillGeneration>  $latestGeneration
     * @param  array<string, SkillReadEntry>  $lastReads
     * @param  list<string>  $waitingKeys
     */
    public function __construct(
        public readonly AgentSession $session,
        public readonly array $selection,
        public readonly Option $handedGeneration,
        public readonly Option $latestGeneration,
        public readonly array $lastReads,
        public readonly array $waitingKeys,
    ) {}

    public function statusOf(SkillEntry $entry): SessionSkillStatus
    {
        $key = $entry->key->key;
        $isSelected = $this->isSelected($key);
        $handedDigest = $this->handedDigestOf($key);
        $generatedDigest = $this->generatedDigestOf($key);
        $reason = $this->reasonOf($key, $isSelected);
        $handedGeneration = $this->handedGenerationOf($handedDigest);
        $hasChanged = $this->hasChanged($entry, $isSelected, $handedDigest);
        $lastRead = $this->lastReads[$key] ?? null;
        $isStillToRead = in_array($key, $this->waitingKeys, true);

        return new SessionSkillStatus(
            $key,
            $entry->revision,
            $generatedDigest,
            $isSelected,
            $reason,
            $handedGeneration,
            $hasChanged,
            $lastRead,
            $isStillToRead,
        );
    }

    private function isSelected(string $key): bool
    {
        return in_array($key, $this->selection['selected'], true);
    }

    private function reasonOf(string $key, bool $isSelected): string
    {
        if ($isSelected) {
            return 'selected';
        }

        return $this->selection['reasons'][$key] ?? 'not-selected';
    }

    /**
     * The digest of the skill as the session was handed it; none for a skill it was not handed.
     */
    private function handedDigestOf(string $key): string|null
    {
        if (! $this->session->hasSkill($key) || $this->handedGeneration->isEmpty()) {
            return null;
        }

        return $this->handedGeneration->get()->entry($key)?->digest;
    }

    private function generatedDigestOf(string $key): string|null
    {
        if ($this->latestGeneration->isEmpty()) {
            return null;
        }

        return $this->latestGeneration->get()->entry($key)?->digest;
    }

    private function handedGenerationOf(string|null $digest): string|null
    {
        if ($digest === null) {
            return null;
        }

        return $this->session->skill_generation_id;
    }

    /**
     * Whether the skill changed since the start: handed now but not then, or handed with another digest.
     */
    private function hasChanged(SkillEntry $entry, bool $isSelected, string|null $handedDigest): bool
    {
        if ($handedDigest === null) {
            return $isSelected;
        }

        return ! $isSelected || $handedDigest !== $entry->rendered->digest;
    }
}
