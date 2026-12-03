<?php

declare(strict_types=1);

namespace App\Skills\Data;

use App\Skills\Resources\HandedSkillsReport;
use JsonSerializable;
use Spatie\LaravelData\Data;

/**
 * The skills as the actor may see them: the newest generation, absent before the first refresh, and what the start of
 * each visible session was handed.
 */
final class SkillStatus extends Data implements JsonSerializable
{
    /**
     * @param  list<HandedSkillsReport>  $sessions
     */
    public function __construct(
        public readonly GenerationReport|null $generation,
        public readonly array $sessions,
    ) {}

    /**
     * @return array{generation: array<string, string|null>|null, sessions: list<array<string, mixed>>}
     */
    public function jsonSerialize(): array
    {
        return [
            'generation' => $this->generation?->jsonSerialize(),
            'sessions' => array_map(fn (HandedSkillsReport $handed) => $handed->jsonSerialize(), $this->sessions),
        ];
    }
}
