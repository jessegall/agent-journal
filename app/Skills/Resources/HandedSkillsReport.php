<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Agents\Models\AgentSession;
use JsonSerializable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * The generation and the skill keys one session's start was handed; a session started before the first refresh was
 * handed none.
 */
final class HandedSkillsReport extends Resource implements JsonSerializable
{
    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(
        #[Ulid]
        public readonly string $sessionId,
        #[Ulid]
        public readonly string|null $generationId,
        public readonly array $skillKeys,
    ) {}

    public static function of(AgentSession $session): self
    {
        return new self($session->id, $session->skill_generation_id, $session->skill_keys);
    }

    /**
     * @return array{session: string, generation: string|null, skills: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'session' => $this->sessionId,
            'generation' => $this->generationId,
            'skills' => $this->skillKeys,
        ];
    }
}
